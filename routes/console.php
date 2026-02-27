<?php

use App\Models\ScanToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
Schedule::command('tickets:export-and-truncate')
    ->weekdays()          // Lundi à vendredi
    ->at('8:00');        // Heure souhaitée


$schedule->call(function () {
    ScanToken::where('expires_at', '<', now())->delete();
})->everyFiveMinutes();
*/