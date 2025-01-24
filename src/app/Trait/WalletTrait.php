<?php


namespace App\Trait;

use App\Enum\LogType;
use App\Jobs\WalletJob;
use App\Models\Transaction;
use App\Models\User;

trait WalletTrait
{
    /**
     * Debit Locked
     * 
     * @param Transaction $transaction
     * @param User $user
     * @return void
     */
    public function debitLocked(Transaction $transaction, User $user): void
    {
        WalletJob::dispatch($transaction, $user, LogType::DISBURSEMENT_DEBIT)->onConnection('disbursement')->onQueue('disbursement');
    }

    /**
     * Reverse Debit Wallet
     * 
     * @param Transaction $transaction
     * @param User $user
     * @return void
     */
    public function reverseDebit(Transaction $transaction, User $user): void
    {
        WalletJob::dispatch($transaction, $user, LogType::REVERSE_DEBIT)->onConnection('disbursement')->onQueue('disbursement');
    }
}
