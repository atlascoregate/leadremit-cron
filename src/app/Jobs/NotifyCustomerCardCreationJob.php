<?php

namespace App\Jobs;

use Illuminate\Support\Str;
use Illuminate\Bus\Queueable;
use App\Models\WebhookEventLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class NotifyCustomerCardCreationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected mixed $flat_card_data;
    protected string $status;
    protected string $message;
    protected mixed $response;
    protected mixed $type;
    protected mixed $mode;

    /**
     * Create a new job instance.
     */
    public function __construct(
        mixed $flat_card_data,
        string $status,
        string $message,
        mixed $response
    ) {
        $this->flat_card_data = $flat_card_data;
        $this->message = $message;
        $this->response = $response;
        $this->type = "creation";
        $this->mode = "card";
        $this->status = $status;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        if ($this->flat_card_data->user->enable_webhook) {
            $attempts = 1;
            $retries = env('RETRY') ?? 3;
            $retryWait = env('RETRY_WAIT') ?? 50;


            $event = Str::lower($this->mode) . "." . Str::lower($this->type) . "." . Str::lower($this->status);
            $data = $this->constructWebhookPayload($event);
            do {
                $response = Http::withHeaders(
                    [
                        "Content-Type" => "application/json",
                        "x-api-key" => base64_encode("{$this->flat_card_data->user->public_key};{$this->flat_card_data->user->secret_key}")
                    ]
                )->post(
                    trim($this->flat_card_data->user->webhook_url),
                    $data
                );

                WebhookEventLog::create(
                    [
                        "user_id" => $this->flat_card_data->user->id,
                        "webhook_url" => $this->flat_card_data->user->webhook_url,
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
        $constructWebhookPayload = [];
        $constructWebhookPayload["event"] = $event;
        $constructWebhookPayload["environment"] = ( config('app.env') === "production" ) ? "Live" : "Sandbox";
        $constructWebhookPayload["data"]["message"] = $this->message;
        $constructWebhookPayload["data"]["type"] = $this->response['data']['type'] ?? null;
        $constructWebhookPayload["data"]["name"] = $this->response['data']['name'] ?? null;
        $constructWebhookPayload["data"]["status"] = $this->response['data']['status'] ?? null;
        $constructWebhookPayload["data"]["individual"]["firstName"] = $this->response['data']['individual']['firstName'] ?? null;
        $constructWebhookPayload["data"]["individual"]["lastName"] = $this->response['data']['individual']['lastName'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["line1"] = $this->response['data']['billingAddress']['line1'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["line2"] = $this->response['data']['billingAddress']['line2'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["city"] = $this->response['data']['billingAddress']['city'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["state"] = $this->response['data']['billingAddress']['state'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["country"] = $this->response['data']['billingAddress']['country'] ?? null;
        $constructWebhookPayload["data"]["billingAddress"]["postalCode"] = $this->response['data']['billingAddress']['postalCode'] ?? null;
        $constructWebhookPayload["data"]["customerReference"] = $this->flat_card_data->customer_reference ?? null;
        $constructWebhookPayload["data"]["providerStatus"] = $this->status;
        $constructWebhookPayload["data"]["createdAt"] = $this->flat_card_data->created_at;
        $constructWebhookPayload["data"]["updatedAt"] = $this->flat_card_data->updated_at;
        $constructWebhookPayload["hash"] = base64_encode(hash_hmac("sha256", json_encode($constructWebhookPayload["data"]), $this->flat_card_data->user->secret_key, true));

        return $constructWebhookPayload;
    }
}
