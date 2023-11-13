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
     * @return bool
     * @throws \Exception
     */
    public function handle(): bool
    {
        $cronitor = new Cronitor\Client(config('services.cronitor.api_key'));
        $taskName = config('services.cronitor.taskname');
        $monitor = $cronitor->monitor($taskName);
        $series = microtime(true);
        $monitor->ping(['state' => 'run', 'series' => $series]);

        try {
            ##Core (Wallet Transfer)
            if($this->action == LogType::WALLET_TRANSFER_CREDIT_BENEFICIARY)
            {
                $walletJob = AccountingService::creditWallet($this->transaction, $this->beneficiaryUser);
            }

            if($this->action == LogType::WALLET_TRANSFER_DEBIT_SENDER)
            {
                $walletJob = AccountingService::debitWallet($this->transaction, $this->user);
            }

            if($this->action == LogType::WALLET_TRANSFER_REVERSE)
            {
                $walletJob = AccountingService::reverseDebit($this->transaction, $this->user);
            }

            // ##Disbursement
            if($this->action == LogType::DEBIT)
            {
                $walletJob = AccountingService::debitWallet($this->transaction, $this->user);
            }

            if($this->action == LogType::DISBURSEMENT_DEBIT)
            {
                $walletJob = AccountingService::completeWalletCharge($this->transaction, $this->user);
            }

            if($this->action == LogType::REVERSE_DEBIT)
            {
                $walletJob = AccountingService::reverseDebit($this->transaction, $this->user);
            }

            // ##Collection
            if ($this->action == LogType::INITIAL_CREDIT) {
                $walletJob = AccountingService::initialCreditWallet($this->transaction, $this->user);
            }

            if($this->action == LogType::CREDIT)
            {
                $walletJob = AccountingService::creditWallet($this->transaction, $this->user);
            }


            if ($this->action === LogType::REVERSE_SUCCESSFUL) {
                return AccountingService::reverseSuccessful($this->transaction, $this->user);
            }

            if ($this->action === LogType::REVERSE_FAILED) {
                return AccountingService::reverseFailed($this->transaction, $this->user);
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
