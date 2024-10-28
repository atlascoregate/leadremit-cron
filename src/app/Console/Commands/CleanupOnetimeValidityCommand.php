<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\CleanupOnetimeValidityJob;

class CleanupOnetimeValidityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:completeonetimevalidity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run onetime validity command';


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
        CleanupOnetimeValidityJob::dispatchSync();
        $this->info("CleanupOnetimeValidityJob Run Successful");
    }
}
