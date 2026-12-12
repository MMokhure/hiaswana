<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    public const TYPES = [
        'agm'      => 'Annual General Meeting',
        'sgm'      => 'Special General Meeting',
        'general'  => 'General Meeting',
        'workshop' => 'Workshop / Event',
    ];

    protected $fillable = ['title', 'type', 'description', 'venue', 'starts_at', 'rsvp_deadline', 'status'];

    protected $casts = [
        'starts_at'     => 'datetime',
        'rsvp_deadline' => 'datetime',
    ];

    public function invitations(): HasMany
    {
        return $this->hasMany(MeetingInvitation::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function rsvpOpen(): bool
    {
        return $this->status === 'open'
            && ($this->rsvp_deadline === null || $this->rsvp_deadline->isFuture())
            && $this->starts_at->isFuture();
    }

    /** @return array{invited:int, attending:int, declined:int, pending:int, checked_in:int} */
    public function stats(): array
    {
        $counts = $this->invitations()->selectRaw('rsvp_status, count(*) as c')->groupBy('rsvp_status')->pluck('c', 'rsvp_status');

        return [
            'invited'    => (int) $counts->sum(),
            'attending'  => (int) ($counts['attending'] ?? 0),
            'declined'   => (int) ($counts['declined'] ?? 0),
            'pending'    => (int) ($counts['pending'] ?? 0),
            'checked_in' => $this->invitations()->whereNotNull('checked_in_at')->count(),
        ];
    }
}
