<?php

namespace App\Models;

use App\Enum\TransactionStatus;
use App\Enum\TransactionTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $table = 'transactions';
    
    public static function logTransaction($data)
    {
        $log = new Transaction();
        $log->user_id = $data['user_id'] ?? 5;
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
        $log->transaction_type = TransactionTypes::DEPOSIT;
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
}
