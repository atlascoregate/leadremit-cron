<?php

namespace App\Jobs;

use App\Enum\Status;
use Illuminate\Bus\Queueable;
use App\Services\Cards\Sudo\SudoService;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class CardCreationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    protected mixed $data;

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
                Status::SUDO => (new SudoService($this->data))->run(),
                default => "Unknown"
            };
        } catch (\Throwable $th) {
            report($th);
        }
    }
}
