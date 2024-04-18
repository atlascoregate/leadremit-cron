<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\VirtualAccountTransactionRefundJob;

class VirtualAccountTransactionRefundCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:virtualaccountrefund';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run Virtual Account Transaction Refund job';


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
        VirtualAccountTransactionRefundJob::dispatchSync();
        $this->info("VirtualAccountTransactionRefund Run Successful");
    }
}
