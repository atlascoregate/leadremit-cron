<?php

namespace App\Jobs;

use App\Enum\LogType;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Cronitor;

class WalletJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $transaction;
    protected $action;
    protected $user;
    protected $beneficiaryUser;

    public function __construct($transaction, User $user, $action, User $beneficiaryUser = null)
    {
        $this->transaction = $transaction;
        $this->action = $action;
        $this->user = $user;
        $this->beneficiaryUser = $beneficiaryUser;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        $cronitor = new Cronitor\Client(config('services.cronitor.api_key'));
        $taskName = config('services.cronitor.taskname');
        $monitor = $cronitor->monitor($taskName);
        $series = microtime(true);
        $monitor->ping(['state' => 'run', 'series' => $series]);
        
        try {
            $transaction = json_decode(json_encode($this->transaction)); //this takes care of nested array
            $action = $this->action;
            ##Core (Wallet Transfer)
            if($action == LogType::WALLET_TRANSFER_CREDIT_BENEFICIARY)
            {
                $walletJob = AccountingService::creditBeneficiary($transaction->amount, $this->user, $this->beneficiaryUser, $transaction->walletLogData);
            }

            if($action == LogType::WALLET_TRANSFER_DEBIT_SENDER)
            {
                $walletJob = AccountingService::debitSender($transaction->amount, $this->user, $transaction->walletLogData);
            }

            if($action == LogType::WALLET_TRANSFER_REVERSE)
            {
                $walletJob = AccountingService::reverseWalletTransfer($transaction->amount, $this->user, $transaction->walletLogData);
            }

            // ##Disbursement
            if($action == LogType::DEBIT) 
            {
                $walletJob = AccountingService::debitWallet($transaction->amount, $this->user, $transaction->walletLogData);
            }
            if($action == LogType::DISBURSEMENT_DEBIT)
            {
                $walletJob = AccountingService::chargeWallet($transaction->amount, $this->user, $transaction->walletLogData);
            }

            if($action == LogType::REVERSE_DEBIT)
            {
                $walletJob = AccountingService::reverseWalletDebit($transaction->amount, $this->user, $transaction->walletLogData);
            }


            // ##Collection
            if($action == LogType::CREDIT)
            {
                $walletJob = AccountingService::creditWallet($transaction->amount, $this->user, $transaction->walletLogData);
            }
            $monitor->ping(['state' => 'complete', 'series' => $series]);
            return $walletJob;
        } catch (\Exception $e) {
            $message = $e->getMessage();
            $truncatedMessage = substr($message, abs(min(0, 1600 - strlen($message))));
            $monitor->ping([
                'state' => 'fail',
                'message' => $truncatedMessage,
                'series' => $series,
            ]);
            throw $e;
        }
    }
}
