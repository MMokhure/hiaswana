<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Uploaded images live on the public disk; ones shipped with the site start with "assets/". */
class SiteImage
{
    public static function url(?string $path): ?string
    {
        return match (true) {
            ! $path                           => null,
            str_starts_with($path, 'assets/') => asset($path),
            default                           => Storage::disk('public')->url($path),
        };
    }

    /** Removes an uploaded image; shipped ones stay. */
    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'assets/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
