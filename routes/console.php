<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Generate tagihan bulanan; tidak duplikat. (F.1; jalankan `php artisan schedule:run`.)
Schedule::command('kost:generate-invoices')->daily();

// Pengingat jatuh tempo in-app H-3/H-1/terlambat; tidak duplikat. (G.2)
Schedule::command('kost:remind-due-payments')->daily();

// Notifikasi laporan bulanan ke admin pada tanggal 1 untuk laporan bulan sebelumnya.
Schedule::command('kost:notify-monthly-report')->monthlyOn(1, '08:00')->timezone('Asia/Jakarta');

// Nonaktifkan temporary: lepas kamar bila tidak reaktivasi dalam maksimal 2 hari.
Schedule::command('kost:release-expired-reactivation')->hourly();
