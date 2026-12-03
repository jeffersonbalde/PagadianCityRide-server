<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('rides:expire')->everyMinute()->withoutOverlapping();

// A passenger waits for the driver they chose, so this is looked at often.
Schedule::command('rides:open-unanswered')->everyTenSeconds()->withoutOverlapping();

Schedule::command('alerts:prune')->dailyAt('03:30')->withoutOverlapping();

Schedule::command('places:import')->weeklyOn(0, '03:00')->withoutOverlapping();
