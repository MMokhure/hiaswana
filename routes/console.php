<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily membership renewal reminders. Needs a server cron running
// `php artisan schedule:run` every minute, or an external scheduler hitting
// /cron/{CRON_SECRET} (see routes/web.php).
\Illuminate\Support\Facades\Schedule::command('members:remind')->dailyAt('07:00')->timezone('Africa/Gaborone');
