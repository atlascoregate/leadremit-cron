<?php

namespace App\Services\PayoutService;


use App\Enum\Status;
use App\Enum\TransactionStatus;
use App\Enum\TransactionType;
use App\Enum\TransactionTypes;
use App\Enum\WalletActions;
use App\Models\Transaction;
use App\Services\AccountingService;
use App\Services\PayoutService\Payout;
use Illuminate\Support\Facades\Log;

class PayoutTransferProcessor extends Payout
{
    public $transaction;
    public $data;
    public function __construct($transaction, $data)
    {
        $this->transaction = $transaction;
        $this->data = $data;
    }

    public function processQueue()
    {
        $transaction = $this->transaction;
        $requestData = $this->data;
        if ($transaction->status == TransactionStatus::SUCCESSFUL) return $transaction;

        //Audit check before sending to processor only if its not a virtual account transaction refund
        if (!$transaction->parent_transaction) {
            $auditCheck = AccountingService::auditCheck($transaction->id, [WalletActions::DEBIT_AVAILABLE_BALANCE, WalletActions::CREDIT_LOCKED_BALANCE]);
            if(!$auditCheck) return false;
        }

        $recipientData = json_decode($transaction->recipient);
        $data = [
            'account_number' => $recipientData->recipient_account_number,
            'bank_code' => $recipientData->recipient_bank_code,
            'amount' => $transaction->amount,
            "narration" => $recipientData->narration,
            'customer_name' => $recipientData->customer_name,
            'country' => ( isset($requestData["country"]) && !empty($requestData["country"]) ) ? $requestData["country"] : "NG", 
            'currency' => ( isset($requestData["currency"]) && !empty($requestData["currency"]) ) ? $requestData["currency"] : "NGN", 
            'tms' => ( $transaction->tms_meta && $transaction->tms_meta != null ) ? json_decode($transaction->tms_meta, true) : []
        ];
        if($data["country"] != "NG" && $data["currency"] != "NGN") {
            return $this->payoutIntAfr(
                $transaction,
                $data,
                $transaction->user,
                $transaction->reference
            );
        }

        return $this->payout(
            $transaction,
            $data,
            $transaction->user,
            $transaction->reference
        );
    }

    public function requery()
    {
        $transaction = $this->transaction;
        $endpoint = $this->constant('base_url') . '/transfers/verify/'. $transaction->reference;
        $response = $this->apiGet($endpoint);

        $temporary_error_message = "You have reached the Production environment of Disbursement Service";
        if (isset($response->message) && $response->message === $temporary_error_message) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->provider_status = "Transaction could not be processed at the moment, please try again later";
            $transaction->meta = json_encode($response);
            $transaction->save();
        } else if (isset($response->status) && ($response->status == 'Pending' || $response->status == 'pending')) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->meta = json_encode($response);
            $transaction->save();
        } else if ($this->isFailed($response)) {
            $transaction = $this->updateTransactionStatus($transaction, $response, TransactionStatus::FAILED);
            $transaction->user->reverseAccount($transaction);
        } else if ($this->isSuccessfull($response)) {
            $transaction = $this->updateTransactionStatus($transaction, $response, TransactionStatus::SUCCESSFUL);
        }
        return $transaction;
    }
}
