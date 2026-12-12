<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Qr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-only page that checks what PDFs, QR codes, emails and uploads need on
 * this server, and shows the real error when something fails.
 */
class SystemCheckController extends Controller
{
    public function index()
    {
        $checks = [];
        $add = function (string $area, string $name, bool $ok, string $detail = '', string $fix = '') use (&$checks) {
            $checks[] = compact('area', 'name', 'ok', 'detail', 'fix');
        };

        $add('Server', 'PHP version', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION, 'PHP 8.2 or newer is required.');
        foreach (['mbstring' => 'PDFs', 'dom' => 'PDFs', 'gd' => 'PNG QR codes in emails (PDFs fall back to SVG)', 'zip' => 'member data export', 'fileinfo' => 'uploads'] as $ext => $for) {
            $add('Server', "PHP extension: {$ext}", extension_loaded($ext), "Needed for {$for}.",
                "Install/enable ext-{$ext} (Docker: docker-php-ext-install {$ext}).");
        }

        $pdfLib = class_exists(\Barryvdh\DomPDF\Facade\Pdf::class) && class_exists(\Dompdf\Dompdf::class);
        $add('Packages', 'PDF library (dompdf)', $pdfLib, $pdfLib ? 'Installed.' : 'Not installed.', 'Run `composer install --no-dev` on the server after pulling.');
        $qrLib = class_exists(\chillerlan\QRCode\QRCode::class);
        $add('Packages', 'QR code library', $qrLib, $qrLib ? 'Installed.' : 'Not installed.', 'Run `composer install --no-dev` on the server after pulling.');

        foreach (['storage/framework/views' => storage_path('framework/views'), 'storage/logs' => storage_path('logs'),
                  'storage/app' => storage_path('app'), 'temp dir (' . sys_get_temp_dir() . ')' => sys_get_temp_dir()] as $label => $dir) {
            $add('Folders', "Writable: {$label}", is_dir($dir) && is_writable($dir), '', 'Make the folder writable by the web server user.');
        }

        foreach (['membership_payments', 'donations', 'documents', 'ballots', 'proxies'] as $table) {
            $has = $this->safe(fn () => Schema::hasTable($table));
            $add('Database', "Table: {$table}", $has === true, '', 'Run `php artisan migrate --force`.');
        }
        $pending = $this->safe(function () {
            $ran = DB::table('migrations')->pluck('migration')->all();
            return collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->diff($ran)->values()->all();
        });
        $add('Database', 'All migrations run', is_array($pending) && ! $pending, is_array($pending) ? ($pending ? 'Pending: ' . implode(', ', $pending) : 'Up to date.') : (string) $pending, 'Run `php artisan migrate --force`.');

        $qr = $this->safe(fn () => strlen(Qr::dataUri('https://example.org')) > 100);
        $add('Documents', 'Generate a QR code', $qr === true, $qr === true ? (Qr::canPng() ? 'PNG' : 'SVG fallback (no GD)') : (string) $qr);

        $pdf = $pdfLib ? $this->safe(function () {
            $out = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<p style="font-family:DejaVu Sans">HIASWANA test</p>')->output();
            return str_starts_with($out, '%PDF') ? true : 'Output was not a PDF.';
        }) : 'PDF library missing.';
        $add('Documents', 'Generate a PDF', $pdf === true, $pdf === true ? 'OK' : (string) $pdf);

        app('mail.manager'); // applies the Email Settings connection, if any
        $add('Email', 'Mailer configured', \App\Support\MailConfig::connected(), \App\Support\MailConfig::describe(), 'Connect a mailbox under Site → Email Settings, otherwise emails only go to the log.');
        $lastFail = \App\Models\EmailLog::where('status', 'failed')->latest('id')->first();
        $lastSent = \App\Models\EmailLog::where('status', 'sent')->latest('id')->first();
        $recentOk = ! $lastFail || ($lastSent && $lastSent->id > $lastFail->id);
        $add('Email', 'Most recent email delivered', $recentOk, $recentOk ? ($lastSent ? 'Last sent ' . $lastSent->created_at->diffForHumans() : 'Nothing sent yet') : 'Last attempt failed ' . $lastFail->created_at->diffForHumans(), 'See Email → Sent log for the error.');

        return view('admin.system-check', ['checks' => collect($checks)->groupBy('area')]);
    }

    /** Runs a check; returns its result, or the error message as a string. */
    private function safe(\Closure $check)
    {
        try {
            return $check();
        } catch (\Throwable $e) {
            return class_basename($e) . ': ' . $e->getMessage();
        }
    }
}
