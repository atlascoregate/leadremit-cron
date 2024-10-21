<?php

namespace App\Console\Commands;

use App\Jobs\CheckForNewMozfinTransactions;
use App\Models\UserAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class QueryMozfinVirtualAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:query-mozfin-virtual-accounts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Query all mozfin virtual accounts on sarepay';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $accounts = UserAccount::where('provider', 'Mozfin')->where('status', 'Active')->get();

        foreach ($accounts as $account) {
            CheckForNewMozfinTransactions::dispatch($account->account_number, $account->user_id)->onConnection('virtualaccount');
        }
    }
}
