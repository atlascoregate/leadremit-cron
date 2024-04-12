<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\TPlusOneSettlementJob;

class TPlusOneSettlementCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:tplusonesettlement';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run TPlusOne settlement job';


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
        TPlusOneSettlementJob::dispatchSync();
        $this->info("TPlusOneSettlementJob Run Successful");
    }
}
