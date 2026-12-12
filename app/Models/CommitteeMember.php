<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CommitteeMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'committee_id',
        'name',
        'role',
        'term_start',
        'term_end',
        'email',
        'phone',
        'organization',
        'bio',
        'photo',
        'sort_order',
    ];

    protected $casts = [
        'term_start' => 'date',
        'term_end'   => 'date',
    ];

    /** Serving now: no end date, or the end date has not passed. */
    public function scopeCurrent($q)
    {
        return $q->where(fn ($w) => $w->whereNull('term_end')->orWhereDate('term_end', '>=', today()));
    }

    public function termEnded(): bool
    {
        return $this->term_end !== null && $this->term_end->lt(today());
    }

    public function termEndsSoon(int $days = 60): bool
    {
        return $this->term_end !== null && ! $this->termEnded() && $this->term_end->lte(today()->addDays($days));
    }

    public function committee(): BelongsTo
    {
        return $this->belongsTo(Committee::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo
            ? Storage::url($this->photo)
            : asset('assets/img/team-default.webp');
    }
}
