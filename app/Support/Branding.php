<?php

namespace App\Support;

class Branding
{
    /** Logo as a data URI so dompdf can embed it without filesystem access rules. */
    public static function logoDataUri(): ?string
    {
        return self::fileUri(public_path('assets/img/logo.png'));
    }

    /** Logo with a see-through background, for the official letterhead. */
    public static function letterheadLogoDataUri(): ?string
    {
        return self::fileUri(public_path('assets/img/logo-letterhead.png')) ?? self::logoDataUri();
    }

    /** The two-colour ribbon in the top corner of the letterhead. */
    public static function ribbonDataUri(): ?string
    {
        return self::fileUri(public_path('assets/img/letterhead-ribbon.png'));
    }

    private static function fileUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }
        $bytes = file_get_contents($path);
        // The type is read from the file itself (logo.png is really a JPEG).
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
