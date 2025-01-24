<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Bus\Queueable;
use App\Models\WebhookEventLog;
use App\Services\Cards\Sudo\SudoService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class NotifyCardAuthorizationRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected mixed $card_data;
    protected mixed $transaction;
    protected User $user;
    protected mixed $type;
    protected mixed $mode;
    protected string $status;

    /**
     * Create a new job instance.
     */
    public function __construct(
        mixed $card_data,
        mixed $transaction,
        User $user
    ) {
        $this->card_data = $card_data;
        $this->transaction = $transaction;
        $this->user = $user;
        $this->type = "authorization";
        $this->mode = "card";
        $this->status = "request";
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        if ($this->user->enable_webhook) {
            $attempts = 1;
            $retries = 0;
            $retryWait = 50;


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

                if($response) {
                    /** Process Wallet */
                    $this->processWallet($response);
                }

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
            "data" => $this->card_data,
            "hash" => base64_encode(hash_hmac("sha256", json_encode($this->card_data), $this->user->secret_key, true))
        ];
    }

    /**
     * Process Wallet
     * 
     * @param mixed $response
     * @return void 
     */
    public function processWallet(mixed $response): void
    {
        match ($this->transaction->channel) {
            Status::SUDO => (new SudoService($this->card_data, $this->transaction, $this->user, $response))->initiateWallet(),
            default => "Unknown"
        };
    }
}
