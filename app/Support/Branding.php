<?php

namespace App\Support;

class Branding
{
    /** Logo as a data URI so dompdf can embed it without filesystem access rules. */
    public static function logoDataUri(): ?string
    {
        $path = public_path('assets/img/logo.png');
        return is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
    }
}
