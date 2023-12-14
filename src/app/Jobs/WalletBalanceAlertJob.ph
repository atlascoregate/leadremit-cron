<?php

namespace App\Jobs;

use App\Services\Slack;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WalletBalanceAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //
        $balances = $this->getChannelBalances();
        $vfd_bal = $balances->data->vfd->balance;
        $gtb_bal = $balances->data->gtb->balance;
        $vfd_limit = env('BALANCE_LIMIT') ?? '1000000';
        $gtb_limit = env('BALANCE_LIMIT') ?? '1000000';

        if (env('APP_ENV') == 'production' || env('WALLET_ALERT_TEST') == 'true') {
            if ((float)$vfd_bal < (float)$vfd_limit) {
                $message = $this->generateSlackMessage("VFD", $vfd_limit);
                $this->sendSlackNotification($message);
            }

            if ((float)$gtb_bal < (float)$gtb_limit) {
                $message = $this->generateSlackMessage("GTB", $gtb_limit);
                $this->sendSlackNotification($message);
            }
        }
    }

    public function getChannelBalances()
    {
        $api_key = env('DISBURSEMENT_API_KEY');
        $api_secret = env('DISBURSEMENT_API_SECRET');
        try {
            $endpoint = env('DISBURSEMENT_BASE_URL') . '/channels/balances';
            $header = [
                'ClientKey' => base64_encode($api_key . ";" . $api_secret),
            ];

            return Http::withHeaders($header)->asJson()->get($endpoint)->object();
        } catch (\Throwable $th) {
            Log::error("Failed to get bank balance: " . $th->getMessage());
        }
    }

    private function generateSlackMessage($channel, $limit): array
    {
        return [
            "blocks" => [
                [
                    "type" => "section",
                    "text" => [
                        "type" => "mrkdwn",
                        "text" => "❌❌ {$channel} balance is less than N" . number_format($limit, 2) . " units."
                    ]
                ]
            ]
        ];
    }

    private function sendSlackNotification(array $message)
    {
        try {
            $slack = new Slack(env('SLACK_NOTIFICATION_URL'), $message);
            $slack->run();
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
}
