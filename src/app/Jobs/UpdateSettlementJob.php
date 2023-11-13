<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\Settlement;
use App\Models\SettlementRef;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateSettlementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $settlements = Settlement::where("settlement_status", Status::PENDING)->where("approval_status", Status::APPROVED)->get();
        foreach ($settlements as $settlement) {
            $hasPending = SettlementRef::where("settlement_id", $settlement->id)->where("status", Status::PENDING)->first();
            $hasFailed = SettlementRef::where("settlement_id", $settlement->id)->where("status", Status::FAILED)->first();
            if (!$hasFailed && !$hasPending) {
                $settlement->settlement_status = Status::SUCCESSFUL;
            }

            $settlement->save();
        }
    }
}
