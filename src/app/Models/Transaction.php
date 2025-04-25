<?php

namespace App\Models;

use App\Enum\TransactionStatus;
use App\Enum\TransactionTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $table = 'transactions';

    protected $casts = [
        'meta' => 'json'
    ];

    public static function logTransaction($data)
    {
        $log = new Transaction();
        $log->user_id = $data['user_id'] ?? null;
        $log->gateway_id = $data['gateway_id'] ?? 1;
        $log->currency_id = $data['currency_id'] ?? 1;
        $log->singlecharge_id = $data['singlecharge_reference'] ?? null;
        $log->reference = $data['reference'] ?? null;
        $log->provider_reference = $data['chanel_reference'] ?? 0;
        $log->customer_reference = $data['trx'] ?? time().rand(1,100);
        $log->amount = $data['amount'] ?? 0;
        $log->net_amount = $data['net_amount'] ?? 0;
        $log->charge = $data['charge'] ?? 0;
        $log->channel_charge = $data['chanel_charge'] ?? 0;
        $log->status = $data['status'] ?? null;
        $log->rate = $data['rate'] ?? 0;
        $log->sender = json_encode([
            'sender_name' => $data['sender_name'] ?? null,
            'sender_bank_code' => $data['sender_bank_code'] ?? null,
            'sender_account_number' => $data['sender_account_number'] ?? null
        ]);
        $log->channel = $data['chanel'] ?? null;
        $log->payment_type = $data['type'] ?? null;
        $log->transaction_type = $data['transaction_type'] ?? TransactionTypes::DEPOSIT;
        $log->provider_status = $data['narration'] ?? TransactionStatus::PENDING;
        $log->meta = json_encode([
            'type_reference' => $data['type_reference'] ?? null
        ]);
        $log->session_id = $data['session_id'] ?? null;

        $log->enable_webhook = $data['enable_webhook'] ?? false;
        $log->account_reference = $data['account_reference'] ?? null;
        $log->callback_sent_at = date('Y-m-d H:i:s');

        $log->save();
        return $log;
    }

    public static function getByReference($reference){
        $transaction = self::where('reference',$reference)->first();
        return $transaction;
    }


    public function cleanResponse()
    {
        $response = [
            'reference' => $this->reference,
            'amount' => $this->amount,
            'net_amount' => $this->net_amount,
            'charge' => $this->charge,
            'status' => $this->status,
            'narration' => $this->narration,
            'is_processed' => $this->is_processed,
            'sender_name' => $this->sender_name,
            'sender_bank_code' => $this->sender_bank_code,
            'sender_account_number' => $this->sender_account_number,
            'session_id' => $this->session_id
        ];
        return $response;
    }

    public static function logDisbursementTransaction($data)
    {
        $log = new Transaction();
        $log->user_id = $data['user_id'] ?? null;
        $log->gateway_id = $data['gateway_id'] ?? 1;
        $log->currency_id = $data['currency_id'] ?? 1;
        $log->singlecharge_id = $data['singlecharge_reference'] ?? null;
        $log->reference = $data['reference'] ?? null;
        $log->provider_reference = $data['chanel_reference'] ?? 0;
        $log->customer_reference = $data['customer_reference'] ?? time().rand(1,100);
        $log->amount = $data['amount'] ?? 0;
        $log->net_amount = $data['net_amount'] ?? 0;
        $log->charge = $data['charge'] ?? 0;
        $log->channel_charge = $data['chanel_charge'] ?? 0;
        $log->status = $data['status'] ?? null;
        $log->rate = $data['rate'] ?? 0;
        $log->recipient = json_encode([
            'recipient_name' => $data['recipient_name'] ?? null,
            'recipient_bank_code' => $data['recipient_bank_code'] ?? null,
            'recipient_account_number' => $data['recipient_account_number'] ?? null
        ]);
        $log->channel = $data['chanel'] ?? null;
        $log->payment_type = TransactionTypes::DISBURSEMENT;
        $log->transaction_type = TransactionTypes::TRANSFER;
        $log->provider_status = $data['narration'] ?? TransactionStatus::PENDING;
        $log->meta = json_encode([
            'type_reference' => $data['type_reference'] ?? null,
            'chanel_comment' => $data['chanel_comment'] ?? null,
            'customer_reference' => $data['customer_reference'] ?? null
        ]);
        $log->session_id = $data['session_id'] ?? null;

        $log->enable_webhook = $data['enable_webhook'] ?? false;
        $log->account_reference = $data['account_reference'] ?? null;
        $log->callback_sent_at = date('Y-m-d H:i:s');
        $log->save();
        return $log;
    }


    public function user(){
        return $this->belongsTo(User::class);
    }


    public function cleanResponseDisbursement()
    {
        $recipient = json_decode($this->recipient);
        $response = [
            'reference' => $this->reference,
            'amount' => $this->amount,
            'charge' => $this->charge,
            'status' => $this->status,
            'recipient_name' => $recipient->recipient_name ?? null,
            'recipient_bank_code' => $recipient->recipient_bank_code ?? null,
            'recipient_account_number' => $recipient->recipient_account_number ?? null,
            'processor_reference' => $this->session_id ?? null,
            'merchant_reference' => $this->customer_reference ?? null,
        ];
        return $response;
    }

    public function isFinal()
    {
        return in_array($this->status, [TransactionStatus::FAILED,TransactionStatus::SUCCESSFUL]);
    }

    /**
     * @return BelongsTo
     */
    public function singlecharge(): BelongsTo
    {
        return $this->belongsTo(SingleCharge::class);
    }

    /**
     * @return BelongsTo
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * @return BelongsTo
     */
    public function parent_transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'parent_transaction_id', 'id');
    }

    public function getBankDetails()
    {
        return [
            "bank_code"      => isset($this->meta['notification']) ? $this->meta['notification']['bankcode'] : null,
            "account_number" => isset($this->meta['notification']) ? $this->meta['notification']['originatoraccountnumber'] : null,
        ];
    }
}
