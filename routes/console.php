<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orientation-exports:prune')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('activitylog:clean --days=365')
    ->weekly()
    ->withoutOverlapping();
