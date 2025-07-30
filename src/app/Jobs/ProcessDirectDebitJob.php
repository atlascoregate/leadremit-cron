<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\Mandate;
use App\Services\MandateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessDirectDebitJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct() {}

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Log::info("about to run ProcessDirectDebitJob");

        $mandates = Mandate::whereDate('start_date', '<=', date("Y-m-d"))
            ->whereDate('end_date', '>=', date("Y-m-d"))
            ->where('type', '<>', 'physical')
            ->where(function ($query) {
                $query->whereNull('next_payment_date')
                    ->orWhereDate('next_payment_date', '<=', date("Y-m-d"));
            })
            ->where(function ($query) {
                $query->whereNotNull('end_date')
                    ->orWhereColumn('end_date', ">", "next_payment_date");
            })
            ->where(function ($query) {
                $query->where('status', Status::PENDING_ACTIVATION)
                    ->orWhere('status', Status::ACTIVE);
            })

            ->get();

        Log::info("about to process " . $mandates->count() . " mandates");
        foreach ($mandates as $mandate) {

            if (strtotime(now()) < strtotime($mandate->start_date)) continue;
            if (!$this->checkIfPaymentIsDue($mandate)) continue;
            (
                new MandateService($mandate)
            )->run();
        }
        return;


    }


    public function checkIfPaymentIsDue($mandate)
    {
        if (date("Y-m-d h:i:s") >= $mandate->start_date && $mandate->next_payment_date == null) return true;

        if (date("Y-m-d h:i:s") >= $mandate->next_payment_date) {
            return true;
        }
        return false;
    }
}
