<?php

namespace App\Http\Controllers\Api;

use Exception;
use App\Enum\Chanel;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\WebHookLog;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class HooksController extends Controller
{

    public function handleFincraHooks(Request $request)
    {
        $event = $request->event;
        if (strpos($event, 'collection')  !== false) {
            $endpoint = config('api.collection_base_url') . '/notification/deposit/fincra';
            return $this->redirector($endpoint, $request);
        } else if (strpos($event, 'payout')  !== false) {
            $endpoint = config('api.disbursement_base_url') . '/notification/payout/fincra';
            return $this->redirector($endpoint, $request);
        }

        throw new ApiException('We cant process this hook - Invalid Webhook Event');
    }

    public function handleVFDHooks(Request $request)
    {
        $endpoint = config('api.collection_base_url') . '/notification/deposit/vfd';
        return $this->redirector($endpoint, $request);
    }

    public function getLogs(){
        $logs = WebHookLog::paginate(20);
        return response()->json($logs);
    }

    public function reRoute($channel, Request $request)
    {
        $this->logHook($channel, $request->all());

        switch ($channel) {
            case (Chanel::FINCRA);
                return  $this->handleFincraHooks($request);
            case (Chanel::VFD);
                return  $this->handleVFDHooks($request);
            default;
                throw new ApiException('We cant process this hook - Invalid Chanel');
        }
    }

    public function logHook($channel, $payload)
    {
        $hook = new WebHookLog();
        $hook->source = $channel;
        $hook->payload = json_encode($payload);
        $hook->save();
        return $hook;
    }

    public function redirector($endpoint, Request $request)
    {
        $method = request()->getMethod();
        $body = json_decode(request()->getContent(), true);
        $headers = request()->header();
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
                'mmessage' => 'Service Gateway Can not Reached'
            ], 502);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'mmessage' =>  $e->getMessage()
            ], 500);
        }
    }
}
