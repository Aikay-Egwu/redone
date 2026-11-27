<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Minute-by-minute so a due reminder is never more than a minute late.
Schedule::command('tasks:send-reminders')
    ->everyMinute()
    ->withoutOverlapping();
