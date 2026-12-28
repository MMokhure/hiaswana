<?php

namespace App\Models;

use App\Support\SiteImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'category',
        'theme',
        'event_date',
        'end_date',
        'location',
        'link_url',
        'image',
        'status',
        'show_on_home',
    ];

    protected $casts = [
        'event_date' => 'date',
        'end_date' => 'date',
        'show_on_home' => 'boolean',
    ];

    /** Over once its last day has passed; an event happening today is not over. */
    public function isOver(): bool
    {
        $last = $this->end_date ?? $this->event_date;

        return $last !== null && $last->lt(today());
    }

    /** "12 May 2027", "12–14 May 2027" or "30 May – 2 June 2027". */
    public function dateLabel(): string
    {
        [$from, $to] = [$this->event_date, $this->end_date];
        if (! $from) {
            return 'Date to be announced';
        }
        if (! $to || $to->lte($from)) {
            return $from->format('j F Y');
        }

        return match (true) {
            $from->isSameMonth($to) => $from->format('j') . '–' . $to->format('j F Y'),
            $from->isSameYear($to)  => $from->format('j F') . ' – ' . $to->format('j F Y'),
            default                 => $from->format('j F Y') . ' – ' . $to->format('j F Y'),
        };
    }

    public function imageUrl(): ?string
    {
        return SiteImage::url($this->image);
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(EventSponsor::class);
    }

    /** Highest level first, then in the order they were added. Empty if the table is not there yet. */
    public function sponsorsInOrder(): Collection
    {
        try {
            $order = array_flip(array_keys(EventSponsor::LEVELS));

            return $this->sponsors->sortBy(fn ($s) => [$order[$s->level] ?? 99, $s->id])->values();
        } catch (QueryException $e) {
            return collect();
        }
    }

    public function categoryLabel(): string
    {
        return ['workshops' => 'Workshop', 'conference' => 'Conference', 'webinars' => 'Webinar', 'forums' => 'Forum'][$this->category] ?? ucfirst($this->category);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
