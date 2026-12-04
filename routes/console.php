<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup otomatis setiap hari 02:00 WIB (database + lampiran lab).
// Aktifkan di server dengan cron: * * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('backup:run')->dailyAt('02:00');

// Pengingat jadwal kontrol besok ke pasien, setiap hari 07:00 WIB.
Schedule::command('notify:control-reminders')->dailyAt('07:00');
