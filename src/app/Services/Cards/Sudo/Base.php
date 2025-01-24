<?php

namespace App\Services\Cards\Sudo;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class Base
{
    const RESPONSE_CODE = "00";
    const SUCCESS_STATUS_CODE = 200;
    const BANK_VERIFICATION_NUMBER_QUERY = "bvn/full?bvn=";
    const NATIONAL_IDENTIFICATION_NUMBER_QUERY = "nin/advance?nin=";
    const IDENTIFICATION_PRODUCT_NAME = "kyc";
    const CREATE_CUSTOMER_PATH = "customers";
    const NAMES_DO_NOT_MATCH = "Kindly contact your bank on your BVN and NIN name match";
    const NAMES_THRESHOLD = 70;
    
    protected mixed $data;
    protected mixed $transaction;
    protected mixed $user;
    protected mixed $response;

    protected string $dojahBaseUrl;
    protected string $dojahSecretKey;
    protected string $dojahAppId;
    protected string $dojahTestBvn;
    protected string $dojahTestNin;

    protected string $baseUrl;
    protected string $apiKey;

    public function __construct(
        $data = null, 
        $transaction = null, 
        $user = null, 
        $response = null
    )
    {
        $this->data = $data;
        $this->transaction = $transaction;
        $this->user = $user;
        $this->response = $response;

        $this->dojahBaseUrl = config('walletservice.dojah_base_url');
        $this->dojahSecretKey = config('walletservice.dojah_secret_key');
        $this->dojahAppId = config('walletservice.dojah_app_id');
        $this->dojahTestBvn = config('walletservice.dojah_test_bvn');
        $this->dojahTestNin = config('walletservice.dojah_test_nin');
        $this->baseUrl = config('cards.sudo_base_url');
        $this->apiKey = config('cards.sudo_api_key');
    }

    /**
     * Make protected post
     * 
     * @param string $path
     * @param mixed $data
     * @return mixed
     */
    protected function makeProtectedPost(string $path, mixed $data): mixed
    {
        $endpoint = "{$this->baseUrl}/$path";
        $response = Http::withHeaders(
            [
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ]
        )->post(
            $endpoint,
            $data
        )->json();

        Log::info($response);
   
        return $response ?? [];
    }

    /**
     * Identity checks
     * 
     * @param mixed $queryParam 
     * @param mixed $path 
     * @return mixed 
     */
    protected function makeProtectedDojahApiGet(mixed $queryParam, mixed $path): mixed
    {
        $url = $this->dojahBaseUrl."/".self::IDENTIFICATION_PRODUCT_NAME."/".$path.$queryParam;
        $response = Http::withHeaders(
            [
                'AppId' => $this->dojahAppId,
                'Authorization' => $this->dojahSecretKey
            ]
        )->asJson()->get($url)->json();
        
        return $response;
    }
}
