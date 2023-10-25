<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Enum\TransactionType;
use App\Enum\WalletActions;
use App\Models\Transaction;
use App\Models\UserAccount;
use App\Models\WalletLog;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CompleteVirtualAccountDepositJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $dateFrom24HourBack = Carbon::now()->subHours(24)->format("Y-m-d");
        $transactions = Transaction::where("transaction_type", TransactionType::COLLECTION)
            ->where("payment_type", TransactionType::VIRTUAL_ACCOUNT)
            ->where("status", Status::PENDING)
            ->whereDate("created_at", "<=", $dateFrom24HourBack)
            ->where("provider_status", Status::PROCESSING)
            ->get();

        foreach ($transactions as $transaction) {
            // check that the wallet was not already credited
            $actions = [WalletActions::CREDIT_AVAILABLE_BALANCE, WalletActions::CREDIT_LEDGER_BALANCE];
            $wallet_log = WalletLog::where("transaction_id", $transaction->id)->whereIn("balance_type", $actions)->get();
            $userAccount = UserAccount::where("status", Status::ACTIVE)
                ->where("account_number", $transaction->virtual_account_number)
                ->where("account_reference", $transaction->virtual_account_reference)
                ->first();
            if (!$wallet_log && $userAccount) {
                $meta = json_decode($transaction->meta, true);
                if (isset($meta['notification'])) {
                    $creditWalletCheck = AccountingService::creditWallet($transaction->net_amount, $transaction->user, $transaction);
                    if ($creditWalletCheck) {
                        //update transaction
                        if ($userAccount->validity_type === Status::ONETIME) {
                            $transaction->expected_amount = $userAccount->amount;
                            $transaction->status = $userAccount->amount > $transaction->amount ? Status::INCOMPLETE : Status::SUCCESSFUL;
                        }else {
                            $transaction->status = Status::SUCCESSFUL;
                        }
                        $transaction->provider_status = Status::SUCCESSFUL;
                        $transaction->save();

                        NotifyCustomerJob::dispatch($transaction)
                            ->onConnection('webhook')
                            ->onQueue('webhook');

                        return $transaction;
                    }
                }
            }
        }
    }
}
