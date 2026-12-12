<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cleans an uploaded signature (a scan or phone photo) so it sits well on
 * the letter: paper turns transparent, the ink is kept, the image is cropped
 * to the signature and scaled down. Stored privately on the local disk.
 */
class SignatureImage
{
    public const MAX_KB = 4096;

    public const RULES = ['image', 'mimes:png,jpg,jpeg,webp', 'max:' . self::MAX_KB];

    /** Returns PNG bytes. */
    public static function process(UploadedFile $file): string
    {
        $raw = file_get_contents($file->getRealPath());
        if (! function_exists('imagecreatefromstring') || ! ($src = @imagecreatefromstring($raw))) {
            return $raw;
        }

        // Scale down first: signatures don't need more than ~900px.
        $w = imagesx($src); $h = imagesy($src);
        $scale = min(1, 900 / max($w, 1), 400 / max($h, 1) * 2);
        if ($scale < 1) {
            $src = imagescale($src, max(1, (int) ($w * $scale)), max(1, (int) ($h * $scale)));
            $w = imagesx($src); $h = imagesy($src);
        }

        // Paper brightness: the brightest tones of the picture.
        $samples = [];
        for ($y = 0; $y < $h; $y += max(1, intdiv($h, 40))) {
            for ($x = 0; $x < $w; $x += max(1, intdiv($w, 40))) {
                $samples[] = self::luma(imagecolorsforindex($src, imagecolorat($src, $x, $y)));
            }
        }
        sort($samples);
        $paper = $samples[(int) (count($samples) * 0.7)] ?? 255;
        $inkStart = max(40, $paper - 90); // darker than this is fully ink
        $paperStart = max($inkStart + 10, $paper - 25); // lighter than this is paper

        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));

        $minX = $w; $minY = $h; $maxX = -1; $maxY = -1;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorsforindex($src, imagecolorat($src, $x, $y));
                if (($c['alpha'] ?? 0) >= 120) {
                    continue; // already transparent
                }
                $l = self::luma($c);
                if ($l >= $paperStart) {
                    continue;
                }
                $opacity = $l <= $inkStart ? 1 : ($paperStart - $l) / ($paperStart - $inkStart);
                $alpha = (int) round(127 * (1 - $opacity));
                // Darken the ink a little so faint pen still prints clearly.
                $r = (int) ($c['red'] * 0.6); $g = (int) ($c['green'] * 0.6); $b = (int) ($c['blue'] * 0.6);
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, $alpha));
                if ($opacity > 0.35) {
                    $minX = min($minX, $x); $maxX = max($maxX, $x); $minY = min($minY, $y); $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX >= 0) {
            $pad = 6;
            $minX = max(0, $minX - $pad); $minY = max(0, $minY - $pad);
            $maxX = min($w - 1, $maxX + $pad); $maxY = min($h - 1, $maxY + $pad);
            $out = imagecrop($out, ['x' => $minX, 'y' => $minY, 'width' => $maxX - $minX + 1, 'height' => $maxY - $minY + 1]) ?: $out;
            imagesavealpha($out, true);
        }

        ob_start();
        imagepng($out, null, 9);

        return ob_get_clean();
    }

    public static function store(string $png, string $folder): string
    {
        $path = trim($folder, '/') . '/' . Str::random(32) . '.png';
        Storage::disk('local')->put($path, $png);

        return $path;
    }

    public static function copy(?string $path, string $folder): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return self::store(Storage::disk('local')->get($path), $folder);
    }

    public static function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return self::bytesUri(Storage::disk('local')->get($path));
    }

    public static function bytesUri(?string $bytes): ?string
    {
        if (! $bytes) {
            return null;
        }
        $mime = str_starts_with($bytes, "\x89PNG") ? 'image/png' : ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/png');

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    private static function luma(array $c): float
    {
        return 0.299 * $c['red'] + 0.587 * $c['green'] + 0.114 * $c['blue'];
    }
}
