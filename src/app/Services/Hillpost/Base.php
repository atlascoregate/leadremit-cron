<?php

namespace App\Services\Hillpost;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class Base
{
    const CHANNEL = "Hillpost";
    const PROVIDER_RESPONSE_CODE = "00";
    const IDENTIFICATION_PRODUCT_NAME = "kyc";
    protected string|null $baseUrl;
    protected string|null $apiKey;
    protected string|null $accessToken;
    protected string|null $merchantCode;

    protected string $dojahBaseUrl;
    protected string $dojahSecretKey;
    protected string $dojahAppId;
    protected string $dojahTestBvn;

    public function __construct()
    {
        $this->baseUrl = config('walletservice.hillpost_base_url');
        $this->apiKey = config('walletservice.hillpost_api_key');
        $this->merchantCode = config('walletservice.hillpost_merchant_code');

        $this->dojahBaseUrl = config('walletservice.dojah_base_url');
        $this->dojahSecretKey = config('walletservice.dojah_secret_key');
        $this->dojahAppId = config('walletservice.dojah_app_id');
        $this->dojahTestBvn = config('walletservice.dojah_test_bvn');
    }

    /**
     * Authentication token
     * 
     * @return array|mixed
     */
    protected function authToken(): mixed
    {
        $path = ( config('app.env') !== "Production" ) ? "hillpostwallet" : "";
        $endpoint = "{$this->baseUrl}/{$path}/Auth.svc/api/token";
        $response = Http::withHeaders(
            [
                'Content-Type' => 'application/json'
            ]
        )->post(
            $endpoint,
            [ "ApiKey" => $this->apiKey ]
        )->json();
   
        if ( isset($response["ResponseCode"]) && $response["ResponseCode"] == "00") $this->accessToken = $response["Token"];
        else $this->accessToken = null;
        
        return $this->accessToken;
    }

    /**
     * Make protected post
     * 
     * @param mixed $data
     * @param string|null $accessToken
     * @return mixed
     */
    protected function makeProtectedPost(mixed $data, string|null $accessToken): mixed
    {
        $path = ( config('app.env') !== "Production" ) ? "hillpostwallet" : "";
        $endpoint = "{$this->baseUrl}/{$path}/Account.svc/api/account";
        $response = Http::withHeaders(
            [
                'Authorization' => "Bearer {$accessToken}",
                'Content-Type' => 'application/json'
            ]
        )->post(
            $endpoint,
            $data
        )->json();

        Log::warning($response);
   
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
