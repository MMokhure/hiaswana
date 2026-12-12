<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class Qr
{
    /** PNG bytes for the given text. */
    public static function png(string $text, int $scale = 6): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64'    => false,
            'scale'           => $scale,
            'quietzoneSize'   => 2,
        ]);

        return (new QRCode($options))->render($text);
    }

    /** data: URI, for PDFs and web pages (not email: most clients block these). */
    public static function dataUri(string $text, int $scale = 6): string
    {
        return 'data:image/png;base64,' . base64_encode(self::png($text, $scale));
    }
}
