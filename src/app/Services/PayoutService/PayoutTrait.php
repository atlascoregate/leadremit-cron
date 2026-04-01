<?php

namespace App\Services\PayoutService;

use App\Enum\Channel;
use App\Enum\LogType;
use App\Enum\TransactionType;
use App\Models\ApiLog;
use App\Models\Charge;
use GuzzleHttp\Client;
use App\Models\Transaction;
use App\Models\SettlementRef;
use App\Enum\TransactionStatus;
use App\Exceptions\ApiException;
use App\Jobs\WalletJob;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Enum\Status;

trait PayoutTrait
{

    public function constant($key)
    {
        $data = [
            'base_url' => env('PAYOUT_BASE_URL'),
            'api_key' => env('PAYOUT_API_KEY'),
            'api_secret' => env('PAYOUT_SECRET_KEY'),
            'merchant_name' => env('PAYOUT_MERCHANT_NAME'),
            'merchant_code' => env('PAYOUT_MERCHANT_CODE'),
        ];

        $result  =  $data[$key];
        if (!$result) throw new ApiException('Error getting [' . $key . '] from env');
        return $result;
    }


    public function apiGet($endpoint, $payload = null)
    {

        $client = new Client();
        $request = $client->get(
            $endpoint,
            [
                'json' => $payload,
                'headers' => $this->headers(),
                'exceptions' => false,
                'http_errors' => false
            ]
        );
        $response = $request->getBody()->getContents();
        $this->log($endpoint, $response, null, null);
        return (json_decode($response));
    }

    public function apiPost($endpoint, $payload)
    {
        $client = new Client();

        $request = $client->post(
            $endpoint,
            [
                'json' => $payload,
                'headers' => $this->headers(),
                'exceptions' => false,
                'http_errors' => false
            ]
        );
        $response = $request->getBody()->getContents();
        $this->log($endpoint, $response, null, $payload);
        return (json_decode($response));
    }

    protected function headers()
    {
        return [
            'ClientKey' => base64_encode($this->constant('api_key').';'.$this->constant('api_secret')),
            'Content-Type'=>'application/json'
        ];
    }
    protected function log($endpoint, $response, $reference = null, $request = null)
    {
        $log_data = [
            'reference' => $reference,
            'endpoint' => $endpoint,
            'request' => json_encode($request),
            'response' => json_encode($response)
        ];
        ApiLog::logApiCall($log_data);
    }

    public function isSuccessfull($response)
    {
        return isset($response->status) && in_array(strtolower($response->status), [strtolower(TransactionStatus::SUCCESS), strtolower(TransactionStatus::COMPLETED)]);
    }


    public function isFailed($response)
    {
        return isset($response->status) && !in_array(strtolower($response->status), [strtolower(TransactionStatus::SUCCESS), strtolower(TransactionStatus::COMPLETED)]);
    }

    public function isFailedHook($response)
    {
        return isset($response->data) &&  isset($response->data->success) && $response->data->success == TransactionStatus::FAILED;
    }

    public function checkResponse($response)
    {
        if (!$this->isSuccessfull($response)) throw new ApiException($response->message ?? json_encode($response), 400);
        return false;
    }



    public function checkTransaction($reference)
    {
        $tnx = Transaction::where('provider_reference', $reference)->first();
        return $tnx;
    }



    public function transferDTO($recipient, $data, $user, $reference)
    {
        if($data['narration'] != null){
            $narration = $data['narration'] . " with reference no : " . $reference;
        }else{
            $narration = 'Payment with reference no : ' . $reference;
        }

        $meta = json_decode($user->meta);
        $businessName = $meta->business_name;
        $payload = [
            "reference" => $reference,
            "narration" => $narration,
            "amount" => $data['amount'],
            "bankCode" =>  $data['bank_code'],
            "accountNumber" => $recipient->account_number,
            "merchantName" => $businessName,
            "merchantCode" =>  $user->username,
            "customerName" => $data["customer_name"],
            "tms" => $data["tms"],
            "country" => $data["country"],
            "currency" => $data["currency"]
        ];
        return $payload;
    }

    public function payout($transaction, $data, $user, $reference)
    {
        $recipient = (new PayoutAccount($data))->lookup();
        if (!$recipient)  return  $this->invalidRecipientHandler($transaction);

        $payload = $this->transferDTO($recipient, $data, $user,  $reference);
        $endpoint =  $this->constant('base_url') . '/transfers/process';
        $response = $this->apiPost($endpoint, $payload);

        $temporary_error_message = "You have reached the Production environment of Disbursement Service";
        if (isset($response->message) && $response->message === $temporary_error_message) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->provider_status = "Transaction could not be processed at the moment, please try again.";
            $transaction->meta = json_encode($response);
            $transaction->save();
        } else if (isset($response->status) && ($response->status == 'Pending' || $response->status == 'pending')) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->meta = json_encode($response);
            $transaction->save();
        }   else if ($this->isFailed($response)) {
            $transaction = $this->updateTransaction($transaction, $response, TransactionStatus::FAILED, $recipient);
            //reverse transaction if failed
            /** Update to check for Wasapay Settlement */
            if(Str::contains("SRPSMT_", $transaction->customer_reference)) {
                $settlementRef = SettlementRef::where("reference", $transaction->customer_referene);
                $settlementRef->status = Status::FAILED;
                $settlementRef->save();

            } else if ($transaction->parent_transaction &&
                       $transaction->parent_transaction->payment_type === TransactionType::VIRTUAL_ACCOUNT) {
                $transaction->parent_transaction->schedule_for_refund = false;
                $transaction->parent_transaction->refund_attempt = $transaction->parent_transaction->refund_attempt + 1;
                $transaction->parent_transaction->save();
            } else {
                $this->reverseDebit($transaction, $user);
            }

        } else if ($this->isSuccessfull($response)) {
            //complete debit leg
            $this->completeDebit($transaction, $user);

            $transaction = $this->updateTransaction($transaction, $response, TransactionStatus::SUCCESSFUL, $recipient);
            /** Update to check for Wasapay Settlement */
            if(Str::contains("SRPSMT_", $transaction->customer_reference)) {
                $settlementRef = SettlementRef::where("reference", $transaction->customer_referene);
                $settlementRef->status = Status::SUCCESSFUL;
                $settlementRef->save();
            } else if ($transaction->parent_transaction &&
                       $transaction->parent_transaction->payment_type === TransactionType::VIRTUAL_ACCOUNT) {
                $transaction->parent_transaction->schedule_for_refund = true;
                $transaction->parent_transaction->refunded = true;
                $transaction->parent_transaction->refund_attempt = $transaction->parent_transaction->refund_attempt + 1;
                $transaction->parent_transaction->save();
            }
        } else {
            $transaction = $this->updateRecipient($transaction, $recipient);
        }
        return $transaction;
    }

    public function logTransaction($user, $reference, $charge, $data, $recipient = null)
    {
        $txn_data = [
            'reference' => $reference,
            'user_id' => $user->id,
            'amount' => $data['amount'],
            'net_amount' => $data['amount'] + $charge,
            'charge' => $charge,
            'status' => TransactionStatus::PENDING,
            'recipient_name' => (!empty($data['recipient_name']))? $data['recipient_name'] : $recipient?->name,
            'recipient_bank_code' => $data['bank_code'],
            'recipient_account_number' => $data['account_number'],
            'recipient_bank_name' => $data['recipient_bank_name'] ?? null,
            'narration' => $data['narration'] ?? null,
            'customer_reference' => $data['customer_reference'] ?? null,
            'enable_webhook' => $user->enable_webhook,
            'chanel' => Channel::PAYOUT_SERVICE,
        ];
        return Transaction::logDisbursementTransaction($txn_data);
    }


    public function updateTransaction($transaction, $response = null, $status = TransactionStatus::SUCCESSFUL, $recipient = null)
    {
        $transaction->status = $status;
        $transaction->provider_status = $response->error ?? ($response->message ?? null);
        $transaction->provider_reference = isset($response->data) ? $response->data->internalReference : 0;
        $transaction->account_reference = isset($response->data) ? $response->data->channel : 0;
        $transaction->session_id = isset($response->data) ? $response->data->processorReference : null;
        $transaction->save();
        return $transaction;
    }


    public function updateRecipient($transaction, $recipient)
    {
        $transactionRecipient = json_decode($transaction->recipient);
        $transactionRecipient->recipient_name = $recipient->account_name;
        $transaction->recipient = json_encode($transactionRecipient);
        $transaction->save();
        return $transaction;
    }

    public function updateTransactionStatus($transaction, $response, $status = TransactionStatus::SUCCESSFUL)
    {
        $transaction->status = $status;
        $transaction->provider_status = $response->message ?? null;
        $transaction->provider_reference = isset($response->data) ? $response->data->reference : null;
        $transaction->session_id = isset($response->data) ? $response->data->traceId : null;
        $transaction->save();
        return $transaction;
    }


    /**
     * reverse transaction
     */
    public function reverseDebit(Transaction $transaction, User $user): void
    {
        WalletJob::dispatch($transaction, $user, LogType::REVERSE_DEBIT)->onConnection('disbursement')->onQueue('disbursement');;
    }

    /**
     * Complete debit legs
     */
    public function completeDebit(Transaction $transaction, User $user): void
    {
        WalletJob::dispatch($transaction, $user, LogType::DISBURSEMENT_DEBIT)->onConnection('disbursement')->onQueue('disbursement');;
    }


    public function invalidRecipientHandler($transaction)
    {
        $user = User::find($transaction->user_id);
        $transaction->status = TransactionStatus::FAILED;
        $transaction->narration = 'Account Not Found';
        $transaction->save();
        $this->reverseDebit($transaction, $user);
        throw new ApiException($transaction->narration);
        return $transaction;
    }

    public function payoutIntAfr($transaction, $data, $user, $reference)
    {
        $recipient = (new PayoutAccount())->nameEnquiry($data);
        Log::warning("FRANKFURT - RESPONSE - NAME ENQUIRY");
        LOG::warning(json_encode($recipient));
        if (!$recipient) return  $this->invalidRecipientHandler($transaction);

        $payload = $this->transferDTO($recipient, $data, $user,  $reference);
        Log::warning("BERLIN - REQUEST - TRANSFER");
        LOG::warning($payload);
        $endpoint =  $this->constant('base_url') . '/transfers/int/afr/process';
        $response = $this->apiPost($endpoint, $payload);

        Log::warning("MOSSACH - RESPONSE - TRANSFER");
        LOG::warning($recipient);

        $temporary_error_message = "You have reached the Production environment of Disbursement Service";
        if (isset($response->message) && $response->message === $temporary_error_message) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->provider_status = "Transaction could not be processed at the moment, please try again.";
            $transaction->meta = json_encode($response);
            $transaction->save();
        } else if (isset($response->status) && ($response->status == 'Pending' || $response->status == 'pending')) {
            $transaction->status = TransactionStatus::PENDING;
            $transaction->meta = json_encode($response);
            $transaction->save();
        }   else if ($this->isFailed($response)) {
            $transaction = $this->updateTransaction($transaction, $response, TransactionStatus::FAILED, $recipient);
            //reverse transaction if failed
            /** Update to check for Wasapay Settlement */
            if(Str::contains("SRPSMT_", $transaction->customer_reference)) {
                $settlementRef = SettlementRef::where("reference", $transaction->customer_referene);
                $settlementRef->status = Status::FAILED;
                $settlementRef->save();

            } else if ($transaction->parent_transaction &&
                       $transaction->parent_transaction->payment_type === TransactionType::VIRTUAL_ACCOUNT) {
                $transaction->parent_transaction->schedule_for_refund = false;
                $transaction->parent_transaction->refund_attempt = $transaction->parent_transaction->refund_attempt + 1;
                $transaction->parent_transaction->save();
            } else {
                $this->reverseDebit($transaction, $user);
            }

        } else if ($this->isSuccessfull($response)) {
            //complete debit leg
            $this->completeDebit($transaction, $user);

            $transaction = $this->updateTransaction($transaction, $response, TransactionStatus::SUCCESSFUL, $recipient);
            /** Update to check for Wasapay Settlement */
            if(Str::contains("SRPSMT_", $transaction->customer_reference)) {
                $settlementRef = SettlementRef::where("reference", $transaction->customer_referene);
                $settlementRef->status = Status::SUCCESSFUL;
                $settlementRef->save();
            } else if ($transaction->parent_transaction &&
                       $transaction->parent_transaction->payment_type === TransactionType::VIRTUAL_ACCOUNT) {
                $transaction->parent_transaction->schedule_for_refund = true;
                $transaction->parent_transaction->refunded = true;
                $transaction->parent_transaction->refund_attempt = $transaction->parent_transaction->refund_attempt + 1;
                $transaction->parent_transaction->save();
            }
        } else {
            $transaction = $this->updateRecipient($transaction, $recipient);
        }
        return $transaction;
    }

}
