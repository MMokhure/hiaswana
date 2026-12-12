<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Broadcast extends Model
{
    protected $fillable = [
        'subject', 'body', 'audience', 'recipients_count', 'sent_count',
        'failed_count', 'failed_emails', 'sent_by', 'sent_at',
    ];

    protected $casts = [
        'sent_at'       => 'datetime',
        'failed_emails' => 'array',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function audienceLabel(): string
    {
        return Member::AUDIENCES[$this->audience] ?? $this->audience;
    }

    /** Replace {name}, {surname}, {membership_number}, {valid_until} placeholders. */
    public static function personalise(string $text, Member $member): string
    {
        return strtr($text, [
            '{name}'              => $member->name,
            '{surname}'           => (string) $member->surname,
            '{membership_number}' => (string) $member->membership_number,
            '{valid_until}'       => $member->membership_expires_at?->format('d F Y') ?? '',
        ]);
    }
}
