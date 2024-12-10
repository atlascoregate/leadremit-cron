<?php

namespace App\Services\Fidelity;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class Base
{
    const CHANNEL = "Fidelity";
    const PROVIDER_RESPONSE_CODE = "00";
    const IDENTIFICATION_PRODUCT_NAME = "kyc";
    protected string $baseUrl;
    protected string $apiKey;
    protected string $secretKey;
    protected string $dojahBaseUrl;
    protected string $dojahSecretKey;
    protected string $dojahAppId;
    protected string $dojahTestBvn;

    public function __construct()
    {
        $this->baseUrl = config('walletservice.fidelity_base_url');
        $this->apiKey = config('walletservice.fidelity_api_key');
        $this->secretKey = config('walletservice.fidelity_secret_key');

        $this->dojahBaseUrl = config('walletservice.dojah_base_url');
        $this->dojahSecretKey = config('walletservice.dojah_secret_key');
        $this->dojahAppId = config('walletservice.dojah_app_id');
        $this->dojahTestBvn = config('walletservice.dojah_test_bvn');
    }

    /**
     * Make protected post
     *
     * @param mixed $data
     * @return mixed
     */
    protected function makeProtectedPost(mixed $data): mixed
    {
        $request_signature = md5($data["request_ref"].";".$this->secretKey);
        $response = Http::withHeaders(
            [
                'Authorization' => "Bearer {$this->apiKey}",
                'signature' => "{$request_signature}",
                'Content-Type' => 'application/json'
            ]
        )->post(
            $this->baseUrl,
            $data
        )->json();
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
