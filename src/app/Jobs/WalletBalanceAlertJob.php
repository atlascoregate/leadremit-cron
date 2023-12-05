<?php

namespace App\Jobs;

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
        $vfd_bal = $balances['data']['vfd']['balance'];
        $gtb_bal = $balances['data']['gtb']['balance'];

        if (env('APP_ENV') == 'production' || env('WALLET_ALERT_TEST') == 'true') {
            if ($vfd_bal < env('BALANCE_LIMIT')) {
                SlackNotificationJob::dispatch(
                    "VFD balance less than ".env('BALANCE_LIMIT'),
                    "#wallet-balance-alert"
                )->onQueue("core")->onConnection("core");
            }

            if ($gtb_bal < env('BALANCE_LIMIT')) {
                SlackNotificationJob::dispatch(
                    "GTB balance less than ".env('BALANCE_LIMIT'),
                    "#wallet-balance-alert"
                )->onQueue("core")->onConnection("core");
            }
        }
    }

    public function getChannelBalances()
    {
        $api_key = env('API_KEY');
        $api_secret = env('API_SECRET');
        try {
            $endpoint = env('DISBURSEMENT_BASE_URL') . '/channels/balances';
            $header = [
                'ClientKey' => base64_encode($api_key.";".$api_secret),
            ];

            return Http::withHeaders($header)->asJson()->get($endpoint)->object();

        } catch (\Throwable $th) {
            Log::error("Failed to get bank balance: " . $th->getMessage());
        }
    }
}
