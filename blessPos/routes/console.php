<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('attendance:mark-alpha --initialize-today')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('attendance:mark-alpha')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('db:backup')->dailyAt('01:00')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
