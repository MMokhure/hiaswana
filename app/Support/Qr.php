<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR codes. PNG needs PHP's GD extension; where a server lacks it, data URIs
 * fall back to SVG (no extension needed) so cards, letters and badges still work.
 */
class Qr
{
    public static function canPng(): bool
    {
        return extension_loaded('gd');
    }

    /** PNG bytes for the given text. Requires GD (see canPng()). */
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

    /** SVG markup for the given text; works without any image extension. */
    public static function svg(string $text): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64'    => false,
            'quietzoneSize'   => 2,
            'svgAddXmlHeader' => true,
            'drawLightModules' => false,
            'connectPaths'    => true,
        ]);

        return (new QRCode($options))->render($text);
    }

    /** data: URI, for PDFs and web pages (not email: most clients block these). */
    public static function dataUri(string $text, int $scale = 6): string
    {
        return self::canPng()
            ? 'data:image/png;base64,' . base64_encode(self::png($text, $scale))
            : 'data:image/svg+xml;base64,' . base64_encode(self::svg($text));
    }
}
