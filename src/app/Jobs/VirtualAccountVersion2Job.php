<?php

namespace App\Jobs;

use App\Enum\Status;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\Globus\GenerateAccountService;

class VirtualAccountVersion2Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    protected mixed $data;
    protected $globusService;

    public function __construct(mixed $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("I got in here for handle");
            match ($this->data->channel) {
                Status::GLOBUS => (new GenerateAccountService())->virtualAccountCreation_v2($this->data),
                default => "Unknown"
            };
        } catch (\Throwable $th) {
            report($th);
        }
    }
}
