<?php

namespace App\Jobs;

use App\Enum\TransactionStatus;
use App\Models\Transaction;
use App\Models\WebhookEventLog;
use App\Trait\ApiSecretTrait;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NotifyCustomerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ApiSecretTrait;

    protected Transaction $transaction;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Transaction $transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        if ($this->transaction->user->enable_webhook) {
            $attempts = 1;
            $retries = env('RETRY') ?? 1;
            $retryWait = env('RETRY_WAIT') ?? 50000; // usleep expects microseconds

            $event = Str::lower($this->transaction->transaction_type).".".Str::lower(str_replace(' ', '', $this->transaction->payment_type)).".".Str::lower($this->transaction->status);
            try {
                $data = $this->constructWebhookPayload($event);
                do {
                    // if ($attempts > 1) {
                    //     usleep($retryWait); // Delay before retrying
                    // }

                    $response = Http::withHeaders(
                        [
                            "Content-Type" => "application/json",
                            "x-api-key" => base64_encode("{$this->transaction->user->public_key};{$this->transaction->user->secret_key}")
                        ]
                    )->post(
                        $this->transaction->user->webhook_url,
                        $data
                    );

                    Log::info('Webhook Response', [
                        'url' => $this->transaction->user->webhook_url,
                        'status' => $response->status(),
                        'body' => $response->body()
                    ]);

                    WebhookEventLog::create(
                        [
                            "user_id" => $this->transaction->user->id,
                            "webhook_url" => $this->transaction->user->webhook_url,
                            "event" => $event,
                            "payload" => json_encode($data),
                            "last_status_code" => $response->status(),
                            "last_response" => json_encode($response->json()),
                            "last_exception" => $response->toException() ? $response->toException()->getMessage() : null,
                            "attempt" => $attempts
                        ]
                    );

                    // if ($attempts > $retries) {
                    //     Log::info("Maximum retry attempts reached for webhook: {$this->transaction->user->webhook_url} with data: " . json_encode($data));
                    //     break;
                    // }
                    $attempts++;
                } while ((!$response->status() || ($response->status() >= 500 && $response->status() < 600)) && ($attempts <= $retries));
            }catch(Exception $e)
            {
                Log::error("Webhook error: " . $e->getMessage());
            }
        }
    }

    /**
     * @param string $event
     * @return array
     */
    private function constructWebhookPayload(string $event): array
    {
        $data = [
            "customer_reference" => $this->transaction->customer_reference,
            "transaction_reference" => $this->transaction->reference,
            "processorReference" => $this->transaction->provider_reference,
            "amount" => $this->transaction->amount,
            "charge" => $this->transaction->charge,
            "netAmount" => $this->transaction->net_amount,
            "expectedAmount" => $this->transaction->expected_amount ?? $this->transaction->amount,
            "channel" => $this->transaction->payment_type,
            "sender" => json_decode($this->transaction->sender, true),
            "recipient" => $this->transaction->virtual_account_number,
            "account_reference" => $this->transaction->virtual_account_reference,
            "status" => $this->transaction->status,
            "createdAt" => $this->transaction->created_at,
            "updatedAt" => $this->transaction->updated_at,
            "meta" => json_decode($this->transaction->meta),
            "customerMeta" => $this->transaction->singlecharge ? $this->transaction->singlecharge->meta : [],
            "subaccount" => $this->transaction->website_id ? $this->getSubaccountExpectedSettlement() : []
        ];

        if ($this->transaction->status == TransactionStatus::FAILED || $this->transaction->status == TransactionStatus::ABANDONED) {
            $data['failure_reason'] = $this->transaction->reason;
        }

        return [
            "event" => $event,
            "data" => $data,
            "hash" => base64_encode(
                hash_hmac(
                    "sha256",
                    json_encode($data),
                    $this->decryptKey($this->transaction->user->secret_key),
                    true
                )
            )
        ];
    }

    /**
     * @return string[]
     */
    private function getSubaccountExpectedSettlement(): array
    {
        return [
            "token" => $this->transaction->website->token ?? null,
            "expectedSettlementAmount" => (!isset($this->transaction->website->percentage))? null : $this->calculateSettlementAmount(
                $this->transaction->net_amount,
                $this->transaction->website->percentage
            )
        ];
    }

    /**
     * @param string $amount
     * @param string $percentageSplit
     * @return float|int
     */
    private function calculateSettlementAmount(string $amount, string $percentageSplit): float|int
    {
        return round((($percentageSplit/100) * $amount),3);
    }
}
