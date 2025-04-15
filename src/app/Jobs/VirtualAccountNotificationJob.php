<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Support\Str;
use App\Trait\ApiSecretTrait;
use Illuminate\Bus\Queueable;
use App\Models\WebhookEventLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class VirtualAccountNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ApiSecretTrait;

    protected int $userId;

    protected string $status;

    protected string $message;

    protected ?UserAccount $userAccount;

    protected string $type = "generate";

    protected string $mode = "virtualaccount";

    protected string $secretKey;



    /**
     * Create a new job instance.
     */
    public function __construct($userId, $status, $message, $userAccount = null)
    {
        $this->userId      = $userId;
        $this->status      = $status;
        $this->message     = $message;
        $this->userAccount = $userAccount;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::debug(sprintf('Started job to send virtual account notification to user: %s', $this->userId));

        $user = User::find($this->userId);

        $this->secretKey = $user->secret_key;

        if ($user->enable_webhook) {

            $attempts = 1;

            $retries = config('walletservice.webhook_retry_attempt') ?? 0;
            $retryWait = config('walletservice.webhook_retry_wait') ?? 50;

            $event = Str::lower($this->type) . "." . Str::lower($this->mode) . "." . Str::lower($this->status);

            $data = $this->constructWebhookPayload($event);

            do {
                $response = Http::withHeaders(
                    [
                        "Content-Type" => "application/json",
                        "x-api-key" => base64_encode("{$user->public_key};{$this->secretKey}")
                    ]
                )->post(
                    trim($user->webhook_url),
                    $data
                );

                Log::debug(sprintf('Virtual account notification sent for user: %s. attempt: %s', $this->userId, $attempts));

                WebhookEventLog::create(
                    [
                        "user_id" => $user->id,
                        "webhook_url" => $user->webhook_url,
                        "event" => $event,
                        "payload" => json_encode($data),
                        "last_status_code" => $response->status(),
                        "last_response" => $response->json(),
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
                "status"             => $this->status,
                "response_message"   => $this->message,
                "account_name"       => $this->userAccount?->account_name,
                "account_number"     => $this->userAccount?->account_number,
                "account_type"       => $this->userAccount?->account_type,
                "bank"               => $this->userAccount?->bank,
                "bank_code"          => $this->userAccount?->bank_code,
                "customer_reference" => $this->userAccount?->customer_reference,
                "reference"          => $this->userAccount?->account_reference,
                "createdAt"          => $this->userAccount?->created_at,
                "updatedAt"          => $this->userAccount?->updated_at
            ],
            "hash" => base64_encode(hash_hmac("sha256", json_encode($data), $this->decryptKey($this->secretKey), true))
        ];
    }
}
