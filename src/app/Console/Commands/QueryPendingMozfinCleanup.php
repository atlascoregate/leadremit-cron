<?php

namespace App\Console\Commands;

use App\Enum\Status;
use Illuminate\Support\Facades\Log;
use App\Models\MozfinInternalTransaction;
use App\Jobs\IntraTransferToUniswitchAccountJob;
use Illuminate\Console\Command;

class QueryPendingMozfinCleanup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:query-pending-mozfin-cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Query pending mozfin virtual account transfers and push to job to be handled';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $mozfinTransactions = MozfinInternalTransaction::whereStatus(Status::PENDING)->get();

        foreach ($mozfinTransactions as $transaction) {
            $transaction->status = Status::PROCESSING;
            $transaction->save();

            IntraTransferToUniswitchAccountJob::dispatch($transaction)->onConnection('virtualaccount');
        }

    }
}
