<?php

namespace App\Console\Commands;

use App\Jobs\UpdateNDDWorkflowStatusJob;
use Illuminate\Console\Command;

class UpdateNDDWorkflowStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update:workflow_status';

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
        $this->info("UpdateNDDWorkflowStatusJob Run Successful");
    }
}
