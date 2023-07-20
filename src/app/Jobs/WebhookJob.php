<?php

namespace App\Jobs;

use Exception;
use GuzzleHttp\Client;
use App\Models\CallBackLog;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class WebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $user;
    protected $transaction;
    protected $payload;
    public function __construct($user,$transaction,$payload)
    {
        $this->user = $user;
        $this->transaction = $transaction;
        $this->payload = $payload;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $user = $this->user;
        $transaction = $this->transaction;
        $payload = $this->payload;
        $transaction->callback_attempts++;
        $transaction->save();
        $endpoint = $user->webhook_url;

        try {
            $client = new Client();
            $request = $client->post(
                $endpoint,
                [
                    'json' => $payload,
                ]
            );
            $response = $request->getBody()->getContents();

            $transaction->callback_sent;
            $transaction->save();
            $status = true;
            return json_decode($response);
        } catch (Exception $e) {
            $status = false;
            $response = $e->getMessage();
        }
        CallBackLog::log($transaction, $endpoint, $payload, $response, $status);
        return 'ok';
    }
}
