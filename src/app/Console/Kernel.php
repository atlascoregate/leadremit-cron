<?php

namespace App\Console;

use App\Jobs\CompleteVirtualAccountDepositJob;
use App\Jobs\ProcessDirectDebitJob;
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
        // $schedule->job((new WalletBalanceAlertJob)->onQueue('core'))->hourly();

        #Temporarily disable untile finance is ready for automated settlement
        // $schedule->command('job:samedaysettlement')->dailyAt("23:45");
        // $schedule->command('job:tplusonesettlement')->dailyAt("07:00");
        // $schedule->command('job:updatesettlement')->everyThirtyMinutes();
        $schedule->command('job:completeonetimevalidity')->everyThirtyMinutes();
        $schedule->command('job:virtualaccountrefund')->everyFifteenMinutes();
        $schedule->command('app:query-pending-mozfin-cleanup')->hourly();
        $schedule->job((new ProcessDirectDebitJob)->onQueue('collection'))->everyFiveMinutes();

        /**
         * Uncomment to start manual transactions fetching on Mozfin
         */
        // $schedule->command('command:query-mozfin-virtual-accounts')->everyTwoMinutes();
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
