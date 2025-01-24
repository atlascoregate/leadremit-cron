<?php

namespace App\Services\Cards;

use Exception;
use App\Enum\Status;
use App\Enum\PaymentType;
use App\Models\Transaction;
use App\Enum\TransactionType;
use App\Enum\TransactionTypes;
use App\Models\PlasticManagement;
use Illuminate\Support\Facades\Http;


class StoreService
{
    protected mixed $data;
    protected mixed $baseUrl;

    public function __construct(mixed $data = null)
    {
        $this->data = $data;
        $this->baseUrl = config('cards.gateman_core_base_url');
    }
    
    /**
     * Log Customer Card Info
     * 
     * @param mixed $data 
     * @return mixed 
     */
    public function run(): mixed
    {
        return PlasticManagement::create(
            [
                "user_id" => $this->data["user_id"],
                "bvn" => $this->data["bvn"],
                "nin" => $this->data["nin"],
                "type" => $this->data['type'] ?? null,
                "brand" => $this->data['brand'] ?? null,
                "account_type" => $this->data["account_type"] ?? null,
                "customer_reference" => $this->data["customer_reference"] ?? null,
                "reference" => $this->data['reference'] ?? null,
                "provider" => $this->data["provider"] ?? null,
                "meta" => isset($this->data['meta']) ? json_encode($this->data['meta']) : null,
                "bvn_provider_response" => $this->data["bvn_provider_response"] ?? null,
                "nin_provider_response" => $this->data["nin_provider_response"] ?? null,
            ]
        );
    }

    /**
     * Create Session
     * 
     * @param mixed $data 
     * @return void
     */
    public function _createSession(mixed $data): void
    {
        $this->makeProtectedPost($data, "card/session");
    }

    /**
     * Retrieve Single Session
     * 
     * @param mixed $data 
     * @return mixed
     */
    public function _retrieveSingleSession(mixed $data): mixed
    {
        return $this->makeProtectedPost($data, "card/retrieve-single-session");
    }

    /**
     * Retrieve Session
     * 
     * @param mixed $data 
     * @return mixed
     */
    public function _retrieveSession(mixed $data): mixed
    {
        return $this->makeProtectedPost($data, "card/retrieve-session");
    }

    /**
     * Make protected post
     *
     * @param mixed $data
     * @param string $path
     * @return mixed
     */
    protected function makeProtectedPost(mixed $data, string $path): mixed
    {
        $response = Http::withHeaders(
            [
                'Content-Type' => 'application/json'
            ]
        )->post(
            "{$this->baseUrl}/{$path}",
            $data
        )->json();
        return $response;
    }

    /**
     * Create Transaction Record
     * 
     * @return mixed 
     * @throws Exception 
     */
    public function _createTransaction(): mixed
    {
        $idempotencyCheck = $this->checkIdempotency();
        if (!$idempotencyCheck) {
            return Transaction::create(
                [
                    "user_id" => $this->data['user_id'],
                    "reference" => $this->data['reference'] ?? null,
                    "provider_reference" => $this->data['provider_reference'],
                    "customer_reference" => $this->data['customer_reference'] ?? null,
                    "amount" => $this->data['amount'],
                    "net_amount" => $this->data['net_amount'],
                    "charge" => $this->data['charge'],
                    "channel_charge" => $this->data['channel_charge'],
                    "revenue" => $this->data['revenue'],
                    "session_id" => $this->data['session_id'] ?? null,
                    "transaction_type" => TransactionType::PAYOUT,
                    "payment_type" => TransactionType::CARD_WALLET_TRANSACTION,
                    "channel" => $this->data['channel'],
                    "status" => Status::PENDING,
                    "provider_status" => Status::PROCESSING,
                    "narration" => $this->data['narration'] ?? null,
                    "meta" => json_encode($this->data['meta'] ?? null),
                    "platform_charge_id" => $this->data['platform_charge'],
                    "processor_charge_id" => $this->data['processor_charge'],
                    "singlecharge_id" => isset($this->data['single_charge']) ? $this->data['single_charge'] : null,
                    "ip_address" => isset($this->data['ip_address']) ? $this->data['ip_address'] : null,
                    "user_agent" => isset($this->data['user_agent']) ? $this->data['user_agent'] : null
                ]
            );
        } else {
            throw new Exception("Transaction already processed.");
        }
    }

    /**
     * Check Idempotency
     * 
     * @return bool
     */
    private function checkIdempotency(): bool
    {
        $transaction = Transaction::where("transaction_type", TransactionType::PAYOUT)
                                    ->where("payment_type", TransactionType::CARD_WALLET_TRANSACTION)
                                    ->where("channel", $this->data['channel'])
                                    ->where("provider_reference", $this->data['provider_reference'])
                                    ->first();
        if (!$transaction) {
            return false;
        }
        return true;
    }
}
