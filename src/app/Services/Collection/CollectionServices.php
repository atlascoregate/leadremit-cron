<?php

namespace App\Services\Collection;

use Artisan;
use Illuminate\Support\Facades\Http;

class CollectionServices
{
    use CollectionTrait;

    public $user;
    public $data;
    public $singleCharge;
    public function __construct($user, $data = null, $singleCharge = null)
    {
        $this->user = $user;
        $this->data = $data;
        $this->singleCharge = $singleCharge;
    }

    public function ussdBankList()
    {
        $endpoint = config('api.collection_base_url') . "/ussd/banks";
        $response = $this->apiGet($endpoint);
        return $response->data;
    }

    public function processPayment()
    {
        $endpoint = config('api.collection_base_url') . "/checkout/process-payment/" . $this->singleCharge->uuid;
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function completePayment()
    {
        $endpoint = config('api.collection_base_url') . "/checkout/complete";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function generateBankCode()
    {
        $endpoint = config('api.collection_base_url') . "/ussd/generate-code";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function generateAccountNo()
    {
        $endpoint = config('api.collection_base_url') . "/accounts/transfer";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function confirmAccountPayment()
    {
        $endpoint = config('api.collection_base_url') . "/accounts/transfer/confirm";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function virtualAccount()
    {
        $endpoint = config('api.collection_base_url') . "/accounts";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }

    public function confirmUssd(){
        $endpoint = config('api.collection_base_url') . "/ussd/confirm";
        $response = $this->apiPost($endpoint, $this->data);
        return $response;
    }
}
