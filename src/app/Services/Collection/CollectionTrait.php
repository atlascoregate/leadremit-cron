<?php

namespace App\Services\Collection;

use App\Exceptions\ApiException;
use GuzzleHttp\Client;


trait CollectionTrait
{
    public function apiGet($endpoint)
    {
        $client = new Client();
        $request = $client->get(
            $endpoint,
            [
                'headers' => $this->setHeaders(),
                'http_errors' => false,
            ]
        );

        $response = $request->getBody()->getContents();
        $statuscode = $request->getStatusCode();

        if ($statuscode > 300) {
            throw new ApiException(json_decode($response)->message ?? $response);
        }
        
        return json_decode($response);
    }

    public function apiPost($endpoint, $payload = [], $header = [])
    {
        $client = new Client();
        $request = $client->post(
            $endpoint,
            [
                'json' => count($payload) > 0 ? $payload : null,
                'headers' => $this->setHeaders($header),
                'http_errors' => false,
            ]
            
        );
        $response = $request->getBody()->getContents();
        $statuscode = $request->getStatusCode();

        if ($statuscode > 300) {
            throw new ApiException(json_decode($response)->message ?? $response);
        }
        return json_decode($response);
    }

    public function setHeaders()
    {
        $data = [
            'Content-type' => 'application/json',
            'api-key' => $this->user->secret_key,
        ];
        return $data;
    }
}
