<?php
// app/Console/Kernel.php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Models\ScanToken;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        // Nettoyer les tokens expirés toutes les 5 minutes
        $schedule->call(function () {
            ScanToken::where('expires_at', '<', now())->delete();
        })->everyFiveMinutes();

        // Ton export/truncate
        $schedule->command('tickets:export-and-truncate')
            ->weekdays()
            ->at('8:00');
    }

    protected function commands()
    {
        require base_path('routes/console.php');
    }
}