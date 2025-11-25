<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable; 
use App\Services\SwitchService;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Cronitor;


class DisbursementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $transaction;
    protected $data;
    public function __construct($transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        $cronitor = new Cronitor\Client(config('services.cronitor.api_key'));
        $taskName = config('services.cronitor.taskname');
        $monitor = $cronitor->monitor($taskName); 
        $series = microtime(true);
        $monitor->ping(['state' => 'run', 'series' => $series]);

        try {
            $transaction = $this->transaction;
            $data = $this->data;
            $transaction = SwitchService::processQueueDisbursement($transaction, $data);
            $monitor->ping(['state' => 'complete', 'series' => $series]);
            return $transaction;
        } catch (\Exception $e) {
            $message = $e->getMessage();
            $truncatedMessage = substr($message, abs(min(0, 1600 - strlen($message))));
            $monitor->ping([
                'state' => 'fail',
                'message' => $truncatedMessage,
                'series' => $series,
            ]);
        }
    }
    
}
