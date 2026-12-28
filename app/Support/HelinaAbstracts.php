<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The 58 accepted abstracts of HELINA 2025 (Gaborone, August 2025), taken from the published
 * proceedings. Authors' email addresses are left out on purpose, so bots can't harvest them.
 */
class HelinaAbstracts
{
    public const PDF = '/assets/docs/HELINA_2025_Proceedings.pdf';

    private static ?Collection $all = null;

    public static function all(): Collection
    {
        return self::$all ??= collect(json_decode(file_get_contents(resource_path('data/helina-2025-abstracts.json')), true))
            ->map(fn (array $a) => (object) $a);
    }

    public static function find(int $number): ?object
    {
        return self::all()->firstWhere('number', $number);
    }

    /** Countries with how many abstracts each, most first. */
    public static function countries(): Collection
    {
        return self::all()->countBy('country')->sortKeys()->sortDesc();
    }

    /** The abstracts before and after this one, for "previous / next" links. */
    public static function neighbours(int $number): array
    {
        $all = self::all()->values();
        $i = $all->search(fn ($a) => $a->number === $number);

        return [$i > 0 ? $all[$i - 1] : null, $all[$i + 1] ?? null];
    }

    public static function excerpt(object $a, int $length = 260): string
    {
        return \Illuminate\Support\Str::limit(str_replace("\n\n", ' ', $a->abstract), $length);
    }
}
