<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan `php artisan schedule:run` tiap menit (cron / Windows Task Scheduler).
Schedule::command('servis:hitung-prediksi')->hourly();       // mesin kalkulasi prediksi
Schedule::command('servis:pengingat')->dailyAt('08:00');     // auto-reminder WhatsApp H-14 / H-7 / H-0
