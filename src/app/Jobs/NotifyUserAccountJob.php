<?php

namespace App\Jobs;

use App\Enum\Status;
use Illuminate\Support\Str;
use Illuminate\Bus\Queueable;
use App\Models\WebhookEventLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class NotifyUserAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected mixed $user_account_data;
    protected string $response_message;
    protected mixed $generated_account_number;
    protected mixed $validated_account_name;
    protected mixed $type;
    protected mixed $mode;
    protected string $status;

    /**
     * Create a new job instance.
     */
    public function __construct(
        mixed $user_account_data,
        string $status,
        string $response_message,
        string $generated_account_number = null,
        string $validated_account_name = null
    ) {
        $this->user_account_data = $user_account_data;
        $this->response_message = $response_message;
        $this->generated_account_number = $generated_account_number;
        $this->validated_account_name = $validated_account_name;
        $this->type = "generate";
        $this->mode = "virtualaccount";
        $this->status = $status;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::warning("I got here for webhook stage 1");

        if ($this->user_account_data->user->enable_webhook) {
            $attempts = 1;
            $retries = config('walletservice.webhook_retry_attempt') ?? 0;
            $retryWait = config('walletservice.webhook_retry_wait') ?? 50;


            $event = Str::lower($this->type) . "." . Str::lower($this->mode) . "." . Str::lower($this->status);
            $data = $this->constructWebhookPayload($event);
            Log::warning("I got here for webhook stage 2");
            do {
                $response = Http::withHeaders(
                    [
                        "Content-Type" => "application/json",
                        "x-api-key" => base64_encode("{$this->user_account_data->user->public_key};{$this->user_account_data->user->secret_key}")
                    ]
                )->post(
                    $this->user_account_data->user->webhook_url,
                    $data
                );

                WebhookEventLog::create(
                    [
                        "user_id" => $this->user_account_data->user->id,
                        "webhook_url" => $this->user_account_data->user->webhook_url,
                        "event" => $event,
                        "payload" => json_encode($data),
                        "last_status_code" => $response->status(),
                        "last_response" => json_encode($response->json()),
                        "last_exception" => $response->toException() ? $response->toException()->getMessage() : null,
                        "attempt" => $attempts
                    ]
                );

                if ($attempts > 1) {
                    usleep($retryWait);
                    if ($attempts == ($retries - 1)) {
                        $encodedData = json_encode($data);
                        Log::info("Maximum log attempt reached for : {$encodedData}");
                    }
                }
            } while ((!$response->status() || ($response->status() >= 500 && $response->status() < 600)) && ($attempts++ <= $retries));
        }
    }

    /**
     * @param string $event
     * @return array
     */
    private function constructWebhookPayload(string $event): array
    {
        return [
            "event" => $event,
            "data" => $data = [
                "status" => $this->status,
                "response_message" => $this->response_message,
                "account_name" => $this->validated_account_name,
                "account_number" => $this->generated_account_number,
                "account_type" => ($this->user_account_data->account_type == Status::CORPORATE) ? Status::CORPORATE : Status::PERSONAL,
                "bank" => $this->user_account_data->channel,
                "bank_code" => $this->user_account_data->bank_code,
                "customer_reference" => $this->user_account_data->customer_reference,
                "reference" => $this->user_account_data->reference,
                "createdAt" => now(),
                "updatedAt" => now()
            ],
            "hash" => base64_encode(hash_hmac("sha256", json_encode($data), $this->user_account_data->user->secret_key, true))
        ];
    }
}
