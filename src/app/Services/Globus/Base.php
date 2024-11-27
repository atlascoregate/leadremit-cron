<?php

namespace App\Services\Globus;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class Base
{
    const CHANNEL = "Globus";
    const IDENTIFICATION_PRODUCT_NAME = "kyc";
    protected string $baseUrl;
    protected string $authTokenBaseUrl;
    protected string $username;
    protected string $password;
    protected string $scope;
    protected string $clientId;
    protected string $secretKey;
    protected string $accessToken;

    protected string $dojahBaseUrl;
    protected string $dojahSecretKey;
    protected string $dojahAppId;
    protected string $dojahTestBvn;

    public function __construct()
    {
        $this->baseUrl = config('walletservice.globus_base_url');
        $this->authTokenBaseUrl = config('walletservice.globus_auth_token_base_url');
        $this->username = hash('sha256', Carbon::now()->format("Ymd").config('walletservice.globus_client_id'));
        $this->password = hash('sha256', config('walletservice.globus_client_id'));
        $this->scope = config('walletservice.globus_scope');
        $this->clientId = config('walletservice.globus_client_id');
        $this->secretKey = config('walletservice.globus_secret_key');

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
        $payload = [
            "grant_type" => "password",
            "username" => $this->username,
            "password" => $this->password,
            "client_id" => $this->clientId,
            "client_secret" => $this->secretKey,
            "scope" => $this->scope,
        ];
        $endpoint = (config('app.env') === "production") ? $this->authTokenBaseUrl  : "{$this->authTokenBaseUrl}/AuthService/connect/token";
        $response = Http::withHeaders(
            [
                'Content-Type' => 'application/x-www-form-urlencoded'
            ]
        )->asForm()->post(
            $endpoint,
            $payload
        )->json();

        if ( isset($response["access_token"]) ) $this->accessToken = $response["access_token"];
        else $this->accessToken = null;
        
        return $response;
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
        $this->authToken();
        $endpoint = "{$this->baseUrl}/$path";
        Log::warning($endpoint);
        $response = Http::withHeaders(
            [
                'Authorization' => "Bearer {$this->accessToken}",
                'ClientID' => $this->clientId,
                'Content-Type' => 'application/json'
            ]
        )->post(
            $endpoint,
            $data
        )->json();
        Log::warning("RESPONSE", $response);
   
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
