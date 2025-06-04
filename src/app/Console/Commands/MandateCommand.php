<?php

namespace App\Console\Commands;

use App\Jobs\UpdateNDDWorkflowStatusJob;
use Illuminate\Console\Command;

class MandateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:updateNDDWorkflowStatusJob';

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
        UpdateNDDWorkflowStatusJob::dispatchSync();
        $this->info("UpdateNDDWorkflowStatusJob Run Successfully");
    }
}
