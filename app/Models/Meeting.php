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

    public const PARTICIPATION = [
        'in_person' => 'In person',
        'online'    => 'Virtual',
        'hybrid'    => 'Hybrid: physical and virtual',
    ];

    protected $fillable = [
        'title', 'type', 'description', 'venue', 'participation', 'contacts', 'starts_at', 'rsvp_deadline', 'status',
        'agenda', 'minutes', 'minutes_status', 'minutes_approved_at', 'max_proxies', 'show_on_site',
    ];

    protected $casts = [
        'starts_at'           => 'datetime',
        'rsvp_deadline'       => 'datetime',
        'minutes_approved_at' => 'datetime',
        'show_on_site'        => 'boolean',
    ];

    /** @return array<int,string> agenda items, one per non-empty line, without any leading numbering */
    public function agendaItems(): array
    {
        return collect(preg_split('/\r?\n/', (string) $this->agenda))
            ->map(fn ($l) => trim(preg_replace('/^\s*(\d+[.)]|[-*•])\s*/u', '', $l)))
            ->filter()->values()->all();
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class)->orderBy('sort_order')->orderBy('id');
    }

    public function proxies(): HasMany
    {
        return $this->hasMany(Proxy::class);
    }

    /** Voting rights: invited to this meeting, approved and fees current. */
    public function canVote(Member $member): bool
    {
        return $member->status === 'approved'
            && $member->isInGoodStanding()
            && $this->invitations()->where('member_id', $member->id)->exists();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(MeetingInvitation::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function participationLabel(): ?string
    {
        return self::PARTICIPATION[$this->participation] ?? null;
    }

    /** @return array<int,array{name:string,email:string}> from one "Name; email" per line */
    public function contactList(): array
    {
        return collect(preg_split('/\r?\n/', (string) $this->contacts))
            ->map(function ($line) {
                [$name, $email] = array_pad(array_map('trim', explode(';', $line, 2)), 2, '');

                return ['name' => $name, 'email' => $email];
            })
            ->filter(fn ($c) => $c['name'] !== '' && filter_var($c['email'], FILTER_VALIDATE_EMAIL))
            ->values()->all();
    }

    /** A start at midnight means the time is not settled yet. */
    public function timeLabel(): string
    {
        return $this->starts_at->format('H:i') === '00:00' ? 'Time to be confirmed' : $this->starts_at->format('H:i');
    }

    public function whenLabel(string $dateFormat = 'l, d F Y'): string
    {
        return $this->starts_at->format($dateFormat) . ', ' . lcfirst($this->timeLabel());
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
