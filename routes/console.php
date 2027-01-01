<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('titles:refresh')->weekly();
Schedule::command('trakt:sync')->hourly()->withoutOverlapping();
Schedule::command('soundcloud:import-uploads')->hourly()->withoutOverlapping();
