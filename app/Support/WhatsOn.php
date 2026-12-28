<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Meeting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** What the home page shows under "Coming up" and "Past events". */
class WhatsOn
{
    /** @return array{meetings: Collection, upcoming: Collection, past: Collection} */
    public static function forHome(): array
    {
        try {
            $events = Event::published()->where('show_on_home', true)->get();

            return [
                'meetings' => self::meetings(),
                // Events with no date yet are still to come; list them last.
                'upcoming' => $events->reject->isOver()->sortBy(fn (Event $e) => $e->event_date?->timestamp ?? PHP_INT_MAX)->values(),
                'past'     => $events->filter->isOver()->sortByDesc('event_date')->take(3)->values(),
            ];
        } catch (QueryException $e) {
            return ['meetings' => collect(), 'upcoming' => collect(), 'past' => collect()];
        }
    }

    /** Meetings an admin chose to announce publicly, until the end of the day they are held. */
    public static function meetings(): Collection
    {
        try {
            return Meeting::where('show_on_site', true)->where('status', '!=', 'draft')
                ->where('starts_at', '>=', today())->orderBy('starts_at')->get();
        } catch (QueryException $e) {
            return collect();
        }
    }
}
