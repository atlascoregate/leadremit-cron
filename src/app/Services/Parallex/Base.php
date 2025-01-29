<?php

namespace App\Services\Parallex;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class Base
{
    const CHANNEL = "Fidelity";
    const PROVIDER_RESPONSE_CODE = "00";
    const IDENTIFICATION_PRODUCT_NAME = "kyc";
    protected string $baseUrl;
    protected string $username;
    protected string $password;
    protected string $merchantId;
    protected string $dojahBaseUrl;
    protected string $dojahSecretKey;
    protected string $dojahAppId;
    protected string $dojahTestBvn;

    public function __construct()
    {
        $this->baseUrl = config('walletservice.parallex_base_url');
        $this->username = config('walletservice.parallex_username');
        $this->password = config('walletservice.parallex_password');
        $this->merchantId = config('walletservice.parallex_merchant_id');

        $this->dojahBaseUrl = config('walletservice.dojah_base_url');
        $this->dojahSecretKey = config('walletservice.dojah_secret_key');
        $this->dojahAppId = config('walletservice.dojah_app_id');
        $this->dojahTestBvn = config('walletservice.dojah_test_bvn');
    }

    protected function authentication()
    {
        $payload = [
            "username"=> $this->username,
            "password"=> $this->password
        ];

        $response = Http::withHeaders(['Content-Type' => 'application/json'])->post($this->baseUrl."/Login", $payload)->json();
        if(!isset($response['responseCode'])) return false;

        return $response["data"]["token"];
    }

    /**
     * Make protected post
     *
     * @param mixed $data
     * @return mixed
     */
    protected function makeProtectedPost(string $path, mixed $data): mixed
    {
        $authToken = $this->authentication();
        if(!$authToken) return false;
        
        $response = Http::withHeaders(
            [
                'Authorization' => "Bearer {$authToken}",
                'MerchantId' => $this->merchantId,
                'Content-Type' => 'application/json'
            ]
        )->post($this->baseUrl.$path, $data)->json();
        return $response;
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

    /**
     * Identity CAC checks
     * 
     * @param mixed $path 
     * @return mixed 
     */
    protected function makeProtectedDojahCAC(mixed $path): mixed
    {
        $url = $this->dojahBaseUrl."/".self::IDENTIFICATION_PRODUCT_NAME."/".$path;
        $response = Http::withHeaders(
            [
                'AppId' => $this->dojahAppId,
                'Authorization' => $this->dojahSecretKey
            ]
        )->asJson()->get($url)->json();
        
        return $response;
    }
}
