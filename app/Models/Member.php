<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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
        'approved_at',
        'notes',
        'payment_proof',
        'payment_status',
        'privacy_consent_at',
        'terms_consent_at',
        'consent_ip',
        'membership_started_at',
        'membership_expires_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'privacy_consent_at' => 'datetime',
        'terms_consent_at' => 'datetime',
        'membership_started_at' => 'date',
        'membership_expires_at' => 'date',
    ];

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

    public static function generateMembershipNumber(): string
    {
        $prefix = 'HIAS-' . now()->year . '-';

        // Use the highest existing number rather than a count, so deleting a
        // member can't cause the next number to repeat an existing one.
        $highest = static::where('membership_number', 'like', $prefix . '%')
                         ->pluck('membership_number')
                         ->map(fn ($n) => (int) substr($n, strlen($prefix)))
                         ->max() ?? 0;

        return $prefix . str_pad($highest + 1, 4, '0', STR_PAD_LEFT);
    }
}

