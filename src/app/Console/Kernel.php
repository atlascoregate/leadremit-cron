<?php

namespace App\Console;

use App\Jobs\CleanupOnetimeValidityJob;
use App\Jobs\CompleteVirtualAccountDepositJob;
use App\Jobs\CustomSettlementJob;
use App\Jobs\PrepareSettlementJob;
use App\Jobs\SamedaySettlementJob;
use App\Jobs\TPlusOneSettlementJob;
use App\Jobs\UpdateSettlementJob;
// use App\Jobs\WalletBalanceAlertJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job((new CompleteVirtualAccountDepositJob)->onQueue('virtualaccount'))->everyMinute();
        $schedule->job((new SamedaySettlementJob)->onQueue('settlement'))->dailyAt("23:45");
        $schedule->job((new TPlusOneSettlementJob)->onQueue('settlement'))->dailyAt("07:00");
        // $schedule->job((new CustomSettlementJob)->onQueue('settlement'))->dailyAt("07:00");
        $schedule->job((new UpdateSettlementJob)->onQueue('settlement'))->everyThirtyMinutes();
        $schedule->job((new CleanupOnetimeValidityJob)->onQueue('core'))->everyThirtyMinutes();
        // $schedule->job((new WalletBalanceAlertJob)->onQueue('core'))->hourly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
