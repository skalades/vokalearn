<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('attendance:evaluate-daily')
    ->days([1, 2, 3, 4, 5, 6])
    ->timezone('Asia/Jakarta')
    ->everyFifteenMinutes()
    ->between('05:00', '15:00')
    ->withoutOverlapping();

Schedule::command('attendance:evaluate-daily --end-of-day')
    ->days([1, 2, 3, 4, 5, 6])
    ->timezone('Asia/Jakarta')
    ->everyThirtyMinutes()
    ->between('13:30', '23:55')
    ->withoutOverlapping();

Schedule::command('db:backup')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('assignments:notify-overdue')
    ->dailyAt('18:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
