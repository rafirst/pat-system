<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat PAT ke head yang belum selesai, tiap hari jam 08:00 WIB.
// Aktifkan scheduler: php artisan schedule:work  (atau cron / Task Scheduler tiap menit: php artisan schedule:run)
Schedule::command('pat:remind')->dailyAt('08:00')->timezone('Asia/Jakarta');
