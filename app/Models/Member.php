<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'surname',
        'identification_number',
        'nationality',
        'residential_address',
        'postal_address',
        'email',
        'phone',
        'organization',
        'category',
        'status',
        'motivation',
        'membership_number',
        'verification_token',
        'approved_at',
        'notes',
        'payment_proof',
        'payment_status',
        'privacy_consent_at',
        'terms_consent_at',
        'consent_ip',
        'membership_started_at',
        'membership_expires_at',
        'anonymised_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'privacy_consent_at' => 'datetime',
        'terms_consent_at' => 'datetime',
        'membership_started_at' => 'date',
        'membership_expires_at' => 'date',
        'anonymised_at' => 'datetime',
    ];

    /** Audiences that broadcasts and meeting invitations can target. */
    public const AUDIENCES = [
        'active'   => 'Active members (approved, fees current)',
        'approved' => 'All approved members',
        'expired'  => 'Approved members with expired or unpaid fees',
        'pending'  => 'Pending applicants',
        'category:Professional'  => 'Approved Professional members',
        'category:Student'       => 'Approved Student members',
        'category:Associate'     => 'Approved Associate members',
        'category:Institutional' => 'Approved Institutional members',
    ];

    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            $member->verification_token ??= Str::random(32);
        });

        // Payments cascade in the database, so collect their uploaded files first
        // and remove them from storage once the member is gone.
        static::deleting(function (Member $member) {
            $member->filesToDelete = \App\Support\MemberData::files($member);
        });
        static::deleted(function (Member $member) {
            \App\Support\MemberData::deleteFiles($member->filesToDelete ?? []);
        });
    }

    /** @var array<int,string>|null set while deleting */
    public ?array $filesToDelete = null;

    public function getFullNameAttribute(): string
    {
        return trim($this->name . ' ' . $this->surname);
    }

    public function verificationUrl(): string
    {
        if (! $this->verification_token && $this->exists) {
            // Members added outside the app (imports, SQL) may have none yet.
            $this->forceFill(['verification_token' => Str::random(32)])->saveQuietly();
        }

        return route('verify.show', $this->verification_token);
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }

    public function scopeInGoodStanding(Builder $q): Builder
    {
        return $q->approved()->whereDate('membership_expires_at', '>=', Carbon::today());
    }

    public function scopeAudience(Builder $q, string $audience): Builder
    {
        if (str_starts_with($audience, 'category:')) {
            return $q->approved()->where('category', substr($audience, 9));
        }

        return match ($audience) {
            'active'   => $q->inGoodStanding(),
            'approved' => $q->approved(),
            'expired'  => $q->approved()->where(fn ($w) => $w->whereNull('membership_expires_at')
                                                         ->orWhereDate('membership_expires_at', '<', Carbon::today())),
            'pending'  => $q->where('status', 'pending'),
            default    => $q->whereRaw('1 = 0'),
        };
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MembershipPayment::class)->latest();
    }

    /** Annual fee for this member's category, from the admin settings. */
    public function annualFee(): float
    {
        return static::feeForCategory((string) $this->category);
    }

    public static function feeForCategory(string $category): float
    {
        $key = 'membership_fee_' . strtolower($category);
        return (float) setting($key, '0');
    }

    public static function feeCurrency(): string
    {
        return setting('membership_fee_currency', 'BWP');
    }

    public static function periodYears(): int
    {
        return max(1, (int) setting('membership_period_years', '1'));
    }

    /** Approved and fees current. */
    public function isInGoodStanding(): bool
    {
        return $this->status === 'approved' && $this->isMembershipActive();
    }

    public function isMembershipActive(): bool
    {
        return $this->membership_expires_at !== null
            && $this->membership_expires_at->endOfDay()->isFuture();
    }

    /**
     * Membership state for display: active, expired, unpaid.
     */
    public function membershipState(): string
    {
        if ($this->membership_expires_at === null) {
            return 'unpaid';
        }
        return $this->isMembershipActive() ? 'active' : 'expired';
    }

    /**
     * Mark a payment as verified and extend the membership period.
     * Renewals continue from the current expiry date if it hasn't passed yet;
     * otherwise the period starts on the day the payment was made.
     */
    public function applyVerifiedPayment(MembershipPayment $payment, ?int $verifiedBy = null): void
    {
        $paidOn = $payment->paid_on && $payment->paid_on->lte(Carbon::today())
            ? $payment->paid_on->copy()
            : Carbon::today();

        $start = $this->isMembershipActive()
            ? $this->membership_expires_at->copy()->addDay()
            : $paidOn;
        $end = $start->copy()->addYears(static::periodYears())->subDay();

        $payment->update([
            'receipt_number' => $payment->receipt_number ?? \App\Support\Receipts::nextNumber(),
            'status'       => 'verified',
            'verified_at'  => now(),
            'verified_by'  => $verifiedBy,
            'period_start' => $start,
            'period_end'   => $end,
            'paid_on'      => $paidOn,
        ]);

        $this->update([
            'payment_status'        => 'paid',
            'membership_started_at' => $this->membership_started_at ?? $start,
            'membership_expires_at' => $end,
        ]);
    }

    /**
     * Recompute payment_status from the payment records (used after a rejection).
     */
    public function refreshPaymentStatus(): void
    {
        if ($this->payments()->pending()->exists()) {
            $status = 'pending_verification';
        } elseif ($this->isMembershipActive()) {
            $status = 'paid';
        } else {
            $status = 'unpaid';
        }
        $this->update(['payment_status' => $status]);
    }

    /** Prefix for membership numbers: HIAB + 2-digit year + 5-digit count, e.g. HIAB2600001. */
    public const NUMBER_PREFIX = 'HIAB';

    public static function generateMembershipNumber(): string
    {
        $prefix = self::NUMBER_PREFIX . now()->format('y');

        // Use the highest existing number rather than a count, so deleting a
        // member can't cause the next number to repeat an existing one.
        $highest = static::where('membership_number', 'like', $prefix . '%')
                         ->pluck('membership_number')
                         ->filter(fn ($n) => preg_match('/^' . $prefix . '\d{5}$/', $n))
                         ->map(fn ($n) => (int) substr($n, strlen($prefix)))
                         ->max() ?? 0;

        return $prefix . str_pad($highest + 1, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Normalise a typed or scanned membership number: upper-case, no spaces or
     * dashes. Numbers in the old HIAS-2026-0001 style (printed on documents
     * issued before the change) are converted to the current HIAB2600001 style.
     */
    public static function normalizeNumber(string $input): string
    {
        $n = strtoupper(preg_replace('/[\s\-]+/', '', $input));

        if (preg_match('/^HIAS\d{2}(\d{2})(\d{1,5})$/', $n, $m)) {
            return self::NUMBER_PREFIX . $m[1] . str_pad($m[2], 5, '0', STR_PAD_LEFT);
        }

        return $n;
    }
}
