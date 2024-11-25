<?php

namespace App\Services;

use App\Enum\Status;
use App\Jobs\NotifyUserAccountJob;
use App\Jobs\VirtualAccountNotificationJob;
use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenerateMozfinAccountService
{
    const CORPORATE = "Corporate";

    const PERSONAL = "Personal";

    protected $data;

    protected string $baseUrl;

    protected string $walletServiceConnectionKey;

    protected PendingRequest $httpCLient;

    /**
     * Create a new job instance.
     */
    public function __construct($data)
    {
        $this->data                       = $data;
        $this->baseUrl                    = config('services.wallet_service.base_url');
        $this->walletServiceConnectionKey = config('services.wallet_service.connection_key');
    }

    public function run()
    {
        $this->httpCLient = Http::withHeaders([
            "Content-Type" => "application/json",
            "cache-control" => "no-cache"
        ])->baseUrl($this->baseUrl);

        match ($this->data->account_type) {
            self::CORPORATE =>  $this->handleCorporateAcccountCreation(),
            self::PERSONAL  =>  $this->handlePersonalAcccountCreation(),
        };
    }

    private function handleCorporateAcccountCreation()
    {

        $url = sprintf('%s/mozfin/create-corporate-account', $this->baseUrl);

        $this->create($url);
    }

    private function handlePersonalAcccountCreation()
    {

        $url = sprintf('%s/mozfin/create-personal-account', $this->baseUrl);

        $this->create($url);
    }

    private function create($url)
    {

        $header = [
            'Connection-Key' => $this->walletServiceConnectionKey,
            'Content-Type'   => 'application/json',
            'Accept'         => 'application/json',
            'Cache-Control'  => 'no-cache'
        ];

        $response = Http::withHeaders($header)->post($url, $this->data)->json();

        Log::debug(sprintf('Received response from virtual account creation: Data: %s', json_encode($response)));

        $userAccountId = $response['userAccountId'];

        if (is_null($userAccountId)) {

            Log::debug(sprintf('Virtual account not created properly for user: %s', $response['userId']));

            VirtualAccountNotificationJob::dispatch($response['userId'], $response['status'], $response['message'], null)
                ->onConnection('webhook')
                ->onQueue('webhook');
        } else {

            Log::debug(sprintf('Virtual account created successfully for user: %s', $response['userId']));

            $userAccount = UserAccount::find($userAccountId);

            VirtualAccountNotificationJob::dispatch($response['userId'], $response['status'], $response['message'], $userAccount)
                ->onConnection('webhook')
                ->onQueue('webhook');
        }
    }
}
