<?php

namespace App\Jobs;

use App\Enum\Status;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\GenerateMozfinAccountService;
use App\Services\Globus\GenerateAccountService;
use App\Services\Fidelity\GenerateFidelityAccountService;
use App\Services\Hillpost\GenerateHillpostAccountService;
use App\Services\Parallex\GenerateParallexAccountService;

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
                Status::FIDELITY => (new GenerateFidelityAccountService())->initiateVirtualAccount($this->data),
                Status::PARALLEX => (new GenerateParallexAccountService())->initiateVirtualAccount($this->data),
                Status::HILLPOST => (new GenerateHillpostAccountService())->initiateVirtualAccount($this->data),
                default => "Unknown"
            };
        } catch (\Throwable $th) {
            report($th);
        }
    }
}
