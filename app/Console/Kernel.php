<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        // Bank Indonesia publishes on working days
        $schedule->command('currency:fetch-rates')->weekdays()->timezone('Asia/Jakarta')->at('10:00');
        $schedule->command('currency:fetch-rates')->weekdays()->timezone('Asia/Jakarta')->at('16:00');
        // $schedule->command('inspire')->hourly();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
