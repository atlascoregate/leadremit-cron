<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Bus\Queueable;
use App\Models\WebhookEventLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class NotifyCustomerMockCardCreationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected mixed $card_data;
    protected User $user;
    protected string $status;
    protected string $message;
    protected mixed $type;
    protected mixed $mode;

    /**
     * Create a new job instance.
     */
    public function __construct(
        mixed $card_data,
        User $user,
        string $status,
        string $message
    ) {
        $this->card_data = $card_data;
        $this->user = $user;
        $this->message = $message;
        $this->type = "creation";
        $this->mode = "card";
        $this->status = $status;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        if ($this->user->enable_webhook) {
            $attempts = 1;
            $retries = env('RETRY') ?? 3;
            $retryWait = env('RETRY_WAIT') ?? 50;


            $event = Str::lower($this->mode) . "." . Str::lower($this->type) . "." . Str::lower($this->status);
            $data = $this->constructWebhookPayload($event);
            do {
                $response = Http::withHeaders(
                    [
                        "Content-Type" => "application/json",
                        "x-api-key" => base64_encode("{$this->user->public_key};{$this->user->secret_key}")
                    ]
                )->post(
                    trim($this->user->webhook_url),
                    $data
                );

                WebhookEventLog::create(
                    [
                        "user_id" => $this->user->id,
                        "webhook_url" => $this->user->webhook_url,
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
            "environment" => "Sandbox",
            "data" => $data = [
                "message" => $this->message,
                "type" => $this->card_data["type"],
                "name" => $this->card_data["name"],
                "status" => $this->status,
                "individual" => [
                    "firstName" => $this->card_data["individual"]["firstName"],
                    "lastName" => $this->card_data["individual"]["lastName"]
                ],
                "billingAddress" => [
                    "line1" => $this->card_data["billingAddress"]["line1"],
                    "line2" => $this->card_data["billingAddress"]["line2"],
                    "city" => $this->card_data["billingAddress"]["city"],
                    "state" => $this->card_data["billingAddress"]["state"],
                    "country" => $this->card_data["billingAddress"]["country"],
                    "postalCode" => $this->card_data["billingAddress"]["postalCode"]
                ],
                "card" => [
                    "brand" => $this->card_data["card"]["brand"],
                    "number" => $this->card_data["card"]["number"],
                    "expiryMonth" => $this->card_data["card"]["expiryMonth"],
                    "expiryYear" => $this->card_data["card"]["expiryYear"],
                    "expiryDate" => $this->card_data["card"]["expiryDate"],
                    "cvv2" => $this->card_data["card"]["cvv2"],
                    "defaultPin" => $this->card_data["card"]["defaultPin"]
                ],
                "customerReference" => $this->card_data["customerReference"],
                "providerStatus" => $this->card_data["status"],
                "createdAt" => $this->card_data["createdAt"],
                "updatedAt" => $this->card_data["updatedAt"]
            ],
            "hash" => base64_encode(hash_hmac("sha256", json_encode($data), $this->user->secret_key, true))
        ];
    }
}
