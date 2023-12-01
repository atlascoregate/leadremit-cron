<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\UserAccount;
use App\Services\UserAccountTrail\StoreService;
use App\Services\UserDormantAccount\StoreDormantAccountService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupOnetimeValidityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $userAccounts = UserAccount::where("validity_type", Status::ONETIME)->take(100)->get();
        foreach ($userAccounts as $account) {
            //if (Carbon::parse($account->expires_at)->diffInMinutes(Carbon::parse($account->created_at)) > 30) {
                if (Carbon::now() > Carbon::parse($account->expires_at)) {
                $logTrail = (new StoreService($account, $account->user, Status::DORMANT))->run();
                if ($logTrail) {
                    (new StoreDormantAccountService($account, $account->user))->run();
                    $account->delete();
                }
            }
        }
    }
}
