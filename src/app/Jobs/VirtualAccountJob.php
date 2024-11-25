<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Services\GenerateMozfinAccountService;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\Globus\GenerateAccountService;
use Illuminate\Support\Facades\Log;

class VirtualAccountJob implements ShouldQueue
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
            match ($this->data->channel) {
                Status::GLOBUS => (new GenerateAccountService())->initiateVirtualAccount($this->data),
                Status::MOZFIN => (new GenerateMozfinAccountService($this->data))->run(),
                default => "Unknown"
            };
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
            throw $th;
        }
    }
}
