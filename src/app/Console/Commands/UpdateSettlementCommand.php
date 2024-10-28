<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\UpdateSettlementJob;

class UpdateSettlementCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:updatesettlement';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run Update settlement job';


    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        UpdateSettlementJob::dispatchSync();
        $this->info("UpdateSettlementJob Run Successful");
    }
}
