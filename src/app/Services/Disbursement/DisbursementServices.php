<?php

namespace App\Services\Disbursement;

use Artisan;
use Ixudra\Curl\Facades\Curl;
use Illuminate\Support\Facades\Http;
use WpOrg\Requests\Exception\Transport\Curl as TransportCurl;

class DisbursementServices
{
    public function disburse($data, $apiKey = null)
    {
        $endpoint = config('api.disbursement_base_url') ."/queue-disburse";
        $header = [
            'Content-type' => 'application/json',
            'api-key' => (!empty($apiKey))? $apiKey : config('api.key'),
        ];

        $response = Http::withHeaders($header)->asJson()->post($endpoint, $data, [])->object();
        return $response;
    }

    public function verifyAccount($data)
    {
        $endpoint = config('api.disbursement_base_url') ."/verify-account";
        $header = [
            'Content-type' => 'application/json',
            'api-key' => config('api.key'),
        ];

        $response = Http::withHeaders($header)->asJson()->post($endpoint, $data, [])->object();
        return $response;
    }

    public function verifyAccountDirect($data)
    {
        $endpoint = config('api.disbursement_base_url') ."/verify-account-direct";
        $header = [
            'Content-type' => 'application/json',
            'api-key' => config('api.key'),
        ];

        $response = Http::withHeaders($header)->asJson()->post($endpoint, $data, [])->object();
        return $response;
    }
}
