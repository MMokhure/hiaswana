<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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

    /** Uploaded images live on the public disk; ones shipped with the site start with "assets/". */
    public function imageUrl(): ?string
    {
        return match (true) {
            ! $this->image                          => null,
            str_starts_with($this->image, 'assets/') => asset($this->image),
            default                                 => Storage::disk('public')->url($this->image),
        };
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
