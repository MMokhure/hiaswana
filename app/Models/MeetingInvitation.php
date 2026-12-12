<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MeetingInvitation extends Model
{
    protected $fillable = [
        'meeting_id', 'member_id', 'token', 'invited_at', 'rsvp_status',
        'rsvp_at', 'rsvp_note', 'checked_in_at', 'checked_in_by',
    ];

    protected $casts = [
        'invited_at'    => 'datetime',
        'rsvp_at'       => 'datetime',
        'checked_in_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (MeetingInvitation $inv) {
            $inv->token ??= Str::random(32);
        });
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function rsvpUrl(): string
    {
        return route('rsvp.show', $this->token);
    }

    /** Short code printed under the QR for manual entry at the door. */
    public function shortCode(): string
    {
        return strtoupper(substr($this->token, 0, 8));
    }
}
