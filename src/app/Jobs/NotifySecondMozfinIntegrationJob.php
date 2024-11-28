<?php

namespace App\Jobs;


use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Http;

class NotifySecondMozfinIntegrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;

    /**
     * Create a new job instance.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $url = config('walletservice.mozfin_uniswitch_webhook_url');

        if (!$url) {
            Log::error("Mozfin (uniswitch) backend URL not found to foward webhook.");
            return;
        }

        $attempts = 1;

        $retries = config('walletservice.webhook_retry_attempt') ?? 0;
        $retryWait = config('walletservice.webhook_retry_wait') ?? 50;

        do {
            $response = Http::withHeaders(
                [
                    "Content-Type" => "application/json",
                ]
            )->post(
                trim($url),
                $this->data
            );

            if ($attempts > 1) {
                usleep($retryWait);
                if ($attempts == ($retries - 1)) {
                    $encodedData = json_encode($this->data);
                    Log::info("Maximum log attempt reached for : {$encodedData}");
                }
            }
        } while ((!$response->status() || ($response->status() >= 500 && $response->status() < 600)) && ($attempts++ <= $retries));
    }
}
