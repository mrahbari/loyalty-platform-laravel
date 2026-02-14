<?php

namespace App\Console;

use App\Jobs\ProcessExpiredVouchers;
use App\Console\Commands\ConsumeEventsCommand;
use App\Console\Commands\ValidateConfigCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        ConsumeEventsCommand::class,
        ValidateConfigCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        // Schedule the job to run every minute to check for expired vouchers
        $schedule->job(ProcessExpiredVouchers::class)->everyMinute();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}