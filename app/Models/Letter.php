<?php

namespace App\Models;

use App\Support\Branding;
use App\Support\Qr;
use App\Support\RichText;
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

    public const KIND_CONFIRMATION = 'membership_confirmation';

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
        'salutation', 'subject', 'body', 'closing', 'signatory_name', 'signatory_title', 'letter_signatory_id', 'cc', 'created_by',
    ];

    protected $casts = [
        'letter_date'        => 'date',
        'valid_until'        => 'date',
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
        // Remove the letter's own copy of the signature when a draft is deleted.
        static::deleted(function (Letter $letter) {
            if ($letter->signature_path && ! static::where('signature_path', $letter->signature_path)->exists()) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($letter->signature_path);
            }
        });
    }

    /** Signature bytes for an unsaved preview. */
    public ?string $signatureBytes = null;

    public function signatureDataUri(): ?string
    {
        return $this->signatureBytes !== null
            ? \App\Support\SignatureImage::bytesUri($this->signatureBytes)
            : \App\Support\SignatureImage::dataUri($this->signature_path);
    }

    public function hasSignature(): bool
    {
        return $this->signatureBytes !== null || ($this->signature_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($this->signature_path));
    }

    // ── Relations ────────────────────────────────────────────────────────

    public function member()   { return $this->belongsTo(Member::class); }
    public function template() { return $this->belongsTo(LetterTemplate::class, 'letter_template_id'); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }
    public function issuer()   { return $this->belongsTo(User::class, 'issued_by'); }
    public function voider()   { return $this->belongsTo(User::class, 'voided_by'); }
    public function signatory() { return $this->belongsTo(LetterSignatory::class, 'letter_signatory_id'); }

    // ── State ────────────────────────────────────────────────────────────

    public function isDraft(): bool  { return $this->status === 'draft'; }
    public function isIssued(): bool { return $this->status === 'issued'; }
    public function isVoid(): bool   { return $this->status === 'void'; }
    public function isConfirmation(): bool { return $this->kind === self::KIND_CONFIRMATION; }

    public function typeLabel(): string
    {
        return $this->isConfirmation() ? 'Membership confirmation' : ($this->template?->name ?? 'Custom letter');
    }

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
            $this->body = $this->fillPlaceholders($this->body, RichText::isHtml($this->body));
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

    /** $html escapes the values, for bodies written in the rich-text editor. */
    public function fillPlaceholders(?string $text, bool $html = false): string
    {
        $values = $this->placeholderValues();
        if ($html) {
            $values = array_map(fn ($v) => e($v), $values);
        }

        return strtr((string) $text, $values);
    }

    /** Placeholders still in the text that cannot be filled (no member chosen). */
    public function unfilledPlaceholders(): array
    {
        preg_match_all('/\{[a-z_]+\}/', $this->subject . ' ' . $this->body . ' ' . $this->salutation, $m);

        return array_values(array_unique(array_filter($m[0], fn ($p) => ! array_key_exists($p, $this->placeholderValues()) && array_key_exists($p, self::PLACEHOLDERS))));
    }

    /**
     * Letter HTML from the stored body: rich text from the editor (cleaned),
     * or plain text from older letters (blank lines = paragraphs, "- " = bullets).
     * Membership numbers are kept on one line.
     */
    public static function formatBody(string $text): HtmlString
    {
        // Older saves may hold non-breaking spaces from the editor, which stop lines wrapping.
        $html = str_replace(['&nbsp;', "\u{00A0}"], ' ', RichText::toHtml($text));

        return new HtmlString(preg_replace('#\bHIA-\d{4}/\d+\b#', '<span style="white-space:nowrap">$0</span>', $html));
    }

    /** Everything the letter view needs; $screen renders it as a web page instead of a PDF. */
    public function viewData(bool $preview = false, bool $screen = false): array
    {
        $final = $this->isIssued() || $this->isVoid();

        return [
            'letter'  => $this,
            'subject' => $final ? $this->subject : $this->fillPlaceholders($this->subject),
            'body'    => self::formatBody($final ? $this->body : $this->fillPlaceholders($this->body, RichText::isHtml($this->body))),
            'salute'  => $final ? $this->salutation : $this->fillPlaceholders($this->salutation),
            'logo'    => Branding::logoDataUri(),
            'qr'      => $this->isIssued() ? Qr::dataUri($this->verificationUrl(), 4) : null,
            'preview' => $preview || $this->isDraft(),
            'screen'  => $screen,
            'signature' => $this->signatureDataUri(),
        ];
    }

    public function pdf(bool $preview = false)
    {
        if ($this->isConfirmation() && $this->member) {
            return \App\Http\Controllers\Admin\MembershipDocumentController::letterPdf($this->member, $this);
        }

        return Pdf::loadView('pdf.custom-letter', $this->viewData($preview))->setPaper('a4');
    }

    /** Web-page version of the letter, for the preview on its page. */
    public function screenHtml(): string
    {
        if ($this->isConfirmation() && $this->member) {
            return view('pdf.letter', \App\Http\Controllers\Admin\MembershipDocumentController::letterData($this->member, $this) + ['screen' => true])->render();
        }

        return view('pdf.custom-letter', $this->viewData(screen: true))->render();
    }

    /**
     * The register entry for a member's confirmation letter. One letter covers
     * one membership period: downloading or emailing it again reuses the same
     * reference, and a renewal (new expiry date) or a voided letter starts a new one.
     */
    public static function confirmationFor(Member $member): self
    {
        $until = $member->membership_expires_at?->toDateString();
        $existing = static::where('member_id', $member->id)->where('kind', self::KIND_CONFIRMATION)->where('status', 'issued')
            ->when($until, fn ($q) => $q->whereDate('valid_until', $until), fn ($q) => $q->whereNull('valid_until'))
            ->latest('id')->first();
        if ($existing) {
            return $existing;
        }

        $letter = new static([
            'member_id'         => $member->id,
            'letter_date'       => now(),
            'recipient_name'    => $member->full_name,
            'recipient_address' => self::defaultRecipientAddress($member),
            'recipient_email'   => $member->email,
            'salutation'        => "Dear {$member->name},",
            'subject'           => 'Confirmation of Membership',
            'body'              => self::confirmationSummary($member),
            'closing'           => 'Yours sincerely,',
            'created_by'        => auth()->id(),
        ]);
        $letter->applySignatory(LetterSignatory::default());
        $letter->kind = self::KIND_CONFIRMATION;
        $letter->valid_until = $until;
        $letter->save();
        $letter->issue(auth()->id());

        return $letter;
    }

    /** Text kept in the register, so the letter can still be read if the member record is removed. */
    private static function confirmationSummary(Member $member): string
    {
        $row = fn ($label, $value) => '<li><strong>' . e($label) . ':</strong> ' . e($value) . '</li>';

        return '<p>' . e(setting('doc_letter_body', 'We are pleased to confirm that you are a registered member of the Health Informatics Association of Botswana.')) . '</p><ul>'
            . $row('Membership number', $member->membership_number ?? 'pending')
            . $row('Membership category', $member->category)
            . $row('Member since', ($member->membership_started_at ?? $member->approved_at)?->format('d F Y') ?? '—')
            . $row('Current period valid until', $member->membership_expires_at?->format('d F Y') ?? 'Membership fees outstanding')
            . '</ul>';
    }

    /** Signed by this person, with a copy of their signature (or the standard names if none). */
    public function applySignatory(?LetterSignatory $signatory): void
    {
        $this->letter_signatory_id = $signatory?->id;
        $this->signatory_name = $signatory?->name ?? setting('doc_signatory_name', 'The Secretary General');
        $this->signatory_title = $signatory ? $signatory->title : setting('doc_signatory_title', 'Secretary General, HIASWANA');
        $this->signature_path = $signatory?->hasSignature() ? \App\Support\SignatureImage::copy($signatory->signature_path, 'signatures/letters') : null;
    }

    public function recordDownload(): void
    {
        $this->increment('download_count');
        $this->forceFill(['last_downloaded_at' => now()])->saveQuietly();
    }

    public function recordEmail(string|array $to): void
    {
        $this->forceFill(['emailed_at' => now(), 'emailed_to' => mb_substr(implode(', ', (array) $to), 0, 255)])->save();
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
