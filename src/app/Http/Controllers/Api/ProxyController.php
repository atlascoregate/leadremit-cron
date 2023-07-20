<?php

namespace App\Http\Controllers\Api;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class ProxyController extends Controller
{

    public function redirector($base_url, Request $request)
    {
        $method = request()->getMethod();
        $body = json_decode(request()->getContent(), true);
        $path = request()->path() . (request()->getQueryString() ? ('?' . request()->getQueryString()) : '');

        $path = str_replace('api/collection', '', $path);
        $path = str_replace('api/disbursement', '', $path);
        $headers = request()->header();
        $endpoint  = $base_url . $path;
        try {
            $client = new Client();
            $request = $client->{$method}(
                $endpoint,
                [
                    'json' => $body,
                    'headers' => $headers,
                ]
            );
            $response = $request->getBody()->getContents();
            return json_decode($response);
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $response = $e->getResponse();
                $code = $response->getStatusCode();
                $body = json_decode((string) $response->getBody());
                $header = json_decode($response->getHeader('Content-Type')[0]) ?? [];
                return response()->json($body, $code, $header);
            }
            return response()->json([
                'success' => false,
                'mmessage' => $e->getMessage()
            ], 500);
        } catch (ConnectException $e) {
            return response()->json([
                'success' => false,
                'mmessage' => $e->getMessage()
            ], 502);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'mmessage' =>  $e->getMessage()
            ], 500);
        }
    }

    public function collection(Request $request)
    {
        $endpoint = config('api.collection_base_url');
        return $this->redirector($endpoint, $request);
    }

    public function disbursement(Request $request)
    {
        $endpoint = config('api.disbursement_base_url');
        return $this->redirector($endpoint, $request);
    }
}
