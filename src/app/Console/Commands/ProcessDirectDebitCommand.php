<?php

namespace App\Console\Commands;

use App\Jobs\ProcessDirectDebitJob;
use Illuminate\Console\Command;

class ProcessDirectDebitCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:processdirectdebit';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        ProcessDirectDebitJob::dispatchSync();
        $this->info("ProcessDirectDebitJob Run Successful");
    }
}
