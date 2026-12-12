<?php

namespace App\Models;

use App\Support\Branding;
use App\Support\Qr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * A letter written in the portal on the HIASWANA letterhead. Drafts can be
 * edited; issuing gives the letter its reference (HIA/LTR/2026/001) and
 * freezes the text, so the same letter can be downloaded again later.
 */
class Letter extends Model
{
    public const REFERENCE_PREFIX = 'HIA/LTR';

    public const PLACEHOLDERS = [
        '{name}'              => "Member's full name",
        '{first_name}'        => 'First name',
        '{surname}'           => 'Surname',
        '{membership_number}' => 'Membership number',
        '{category}'          => 'Membership category',
        '{organisation}'      => 'Organisation',
        '{member_since}'      => 'Date joined',
        '{valid_until}'       => 'Membership valid until',
        '{standing}'          => '"in good standing" or "not in good standing"',
        '{date}'              => 'Letter date',
    ];

    protected $fillable = [
        'letter_template_id', 'member_id', 'letter_date', 'recipient_name', 'recipient_address', 'recipient_email',
        'salutation', 'subject', 'body', 'closing', 'signatory_name', 'signatory_title', 'cc', 'created_by',
    ];

    protected $casts = [
        'letter_date'        => 'date',
        'issued_at'          => 'datetime',
        'last_downloaded_at' => 'datetime',
        'emailed_at'         => 'datetime',
        'voided_at'          => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Letter $letter) {
            $letter->verification_token ??= Str::random(32);
            $letter->status ??= 'draft';
        });
    }

    // ── Relations ────────────────────────────────────────────────────────

    public function member()   { return $this->belongsTo(Member::class); }
    public function template() { return $this->belongsTo(LetterTemplate::class, 'letter_template_id'); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }
    public function issuer()   { return $this->belongsTo(User::class, 'issued_by'); }
    public function voider()   { return $this->belongsTo(User::class, 'voided_by'); }

    // ── State ────────────────────────────────────────────────────────────

    public function isDraft(): bool  { return $this->status === 'draft'; }
    public function isIssued(): bool { return $this->status === 'issued'; }
    public function isVoid(): bool   { return $this->status === 'void'; }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'issued' => 'bg-success',
            'void'   => 'bg-danger',
            default  => 'bg-secondary',
        };
    }

    /** Give the letter its reference, fill in placeholders and lock it. */
    public function issue(?int $userId): void
    {
        DB::transaction(function () use ($userId) {
            $year = (int) $this->letter_date->format('Y');
            $seq = (int) static::where('year', $year)->lockForUpdate()->max('sequence') + 1;

            $this->subject = $this->fillPlaceholders($this->subject);
            $this->body = $this->fillPlaceholders($this->body);
            $this->salutation = $this->salutation ? $this->fillPlaceholders($this->salutation) : null;
            $this->forceFill([
                'status'    => 'issued',
                'year'      => $year,
                'sequence'  => $seq,
                'reference' => sprintf('%s/%d/%03d', self::REFERENCE_PREFIX, $year, $seq),
                'issued_by' => $userId,
                'issued_at' => now(),
            ])->save();
        });
    }

    public function void(?int $userId, string $reason): void
    {
        $this->forceFill(['status' => 'void', 'voided_by' => $userId, 'voided_at' => now(), 'void_reason' => $reason])->save();
    }

    /** Short code printed on the letter, used with the reference to check it online. */
    public function checkCode(): string
    {
        return strtoupper(substr($this->verification_token, 0, 8));
    }

    public function verificationUrl(): string
    {
        return route('letters.verify', $this->verification_token);
    }

    public function fileName(): string
    {
        $ref = $this->reference ? str_replace('/', '-', $this->reference) : 'DRAFT-' . $this->id;

        return 'HIASWANA-' . $ref . '-' . Str::slug(Str::limit($this->recipient_name, 40, '')) . '.pdf';
    }

    // ── Text ─────────────────────────────────────────────────────────────

    /** @return array<string,string> */
    public function placeholderValues(): array
    {
        $m = $this->member;
        $values = ['{date}' => ($this->letter_date ?? now())->format('d F Y')];
        if ($m) {
            $values += [
                '{name}'              => $m->full_name,
                '{first_name}'        => $m->name,
                '{surname}'           => (string) $m->surname,
                '{membership_number}' => (string) ($m->membership_number ?: 'pending'),
                '{category}'          => (string) $m->category,
                '{organisation}'      => (string) $m->organization,
                '{member_since}'      => ($m->membership_started_at ?? $m->approved_at)?->format('d F Y') ?? 'their approval',
                '{valid_until}'       => $m->membership_expires_at?->format('d F Y') ?? 'the date fees are paid',
                '{standing}'          => $m->isInGoodStanding() ? 'in good standing' : 'not in good standing',
            ];
        } else {
            $values['{name}'] = $this->recipient_name;
        }

        return $values;
    }

    public function fillPlaceholders(?string $text): string
    {
        return strtr((string) $text, $this->placeholderValues());
    }

    /** Placeholders still in the text that cannot be filled (no member chosen). */
    public function unfilledPlaceholders(): array
    {
        preg_match_all('/\{[a-z_]+\}/', $this->subject . ' ' . $this->body . ' ' . $this->salutation, $m);

        return array_values(array_unique(array_filter($m[0], fn ($p) => ! array_key_exists($p, $this->placeholderValues()) && array_key_exists($p, self::PLACEHOLDERS))));
    }

    /**
     * Turn the plain-text body into letter HTML: blank lines separate
     * paragraphs, lines starting with "- " become bullets, **text** is bold.
     */
    public static function formatBody(string $text): HtmlString
    {
        $html = '';
        foreach (preg_split("/\R{2,}/", trim($text)) as $block) {
            $lines = preg_split('/\R/', $block);
            $inline = fn ($s) => preg_replace(
                ['/\*\*(.+?)\*\*/s', '#\bHIA-\d{4}/\d+\b#'],
                ['<strong>$1</strong>', '<span style="white-space:nowrap">$0</span>'],
                e($s)
            );
            if (count(array_filter($lines, fn ($l) => preg_match('/^\s*[-•]\s+/', $l))) === count($lines)) {
                $html .= '<ul>' . implode('', array_map(fn ($l) => '<li>' . $inline(preg_replace('/^\s*[-•]\s+/', '', $l)) . '</li>', $lines)) . '</ul>';
            } else {
                $html .= '<p>' . implode('<br>', array_map($inline, $lines)) . '</p>';
            }
        }

        return new HtmlString($html);
    }

    /** Everything the letter view needs; $screen renders it as a web page instead of a PDF. */
    public function viewData(bool $preview = false, bool $screen = false): array
    {
        $final = $this->isIssued() || $this->isVoid();

        return [
            'letter'  => $this,
            'subject' => $final ? $this->subject : $this->fillPlaceholders($this->subject),
            'body'    => self::formatBody($final ? $this->body : $this->fillPlaceholders($this->body)),
            'salute'  => $final ? $this->salutation : $this->fillPlaceholders($this->salutation),
            'logo'    => Branding::logoDataUri(),
            'qr'      => $this->isIssued() ? Qr::dataUri($this->verificationUrl(), 4) : null,
            'preview' => $preview || $this->isDraft(),
            'screen'  => $screen,
        ];
    }

    public function pdf(bool $preview = false)
    {
        return Pdf::loadView('pdf.custom-letter', $this->viewData($preview))->setPaper('a4');
    }

    public static function defaultSalutation(?Member $member): string
    {
        return $member ? "Dear {$member->name}," : 'Dear Sir/Madam,';
    }

    public static function defaultRecipientAddress(?Member $member): string
    {
        if (! $member) {
            return '';
        }

        return trim(implode("\n", array_filter([$member->organization, $member->postal_address ?: $member->residential_address])));
    }
}
