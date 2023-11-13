<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Enum\TransactionType;
use App\Models\Settlement;
use App\Models\SettlementAccount;
use App\Models\SettlementConfiguration;
use App\Models\SettlementRef;
use App\Models\Website;
use App\Utilities\Helpers;
use Carbon\Carbon;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SamedaySettlementJob implements ShouldQueue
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
     * @throws GuzzleException
     */
    public function handle(): void
    {
        $settlementConfigurations = SettlementConfiguration::where("status", Status::ACTIVE)->get();
        foreach ($settlementConfigurations as $settlementConfiguration) {
            if ($settlementConfiguration->user->has_settlement_configuration) {
                $configuration = json_decode($settlementConfiguration->rule, true);
                if ($configuration['name'] === \App\Enum\SettlementConfiguration::SAMEDAY) {
                    $date = Carbon::now()->format("Y-m-d");
                    $transactions = DB::table("transactions")
                        ->where("user_id", $settlementConfiguration->user_id)
                        ->whereIn("transaction_type", [TransactionType::COLLECTION, TransactionType::REVENUE_SPLIT])
                        ->whereNull("settlement_reference")
                        ->whereDate("created_at", $date)
                        ->select(DB::raw("SUM(net_amount) AS amount, website_id AS subaccount_id"))
                        ->groupBy("website_id")
                        ->get();

                    DB::transaction(function () use ($settlementConfiguration, $date, $transactions) {
                        // create settlement
                        $settlement = Settlement::create(
                            [
                                "user_id" => $settlementConfiguration->user_id,
                                "settlement_date" => $date,
                                "total_amount" => $transactions->sum("amount"),
                                "settlement_status" => Status::PENDING,
                                "approval_status" => Status::PENDING,
                                "settlement_configuration_id" => $settlementConfiguration->id
                            ]
                        );

                        // settlement reference
                        foreach ($transactions as $transaction) {
                            if ($transaction->subaccount_id) {
                                $website = Website::where("id", $transaction->subaccount_id)->first();
                                $settlement_account = SettlementAccount::where("user_id", $settlementConfiguration->user_id)
                                    ->where("subaccount_id", $transaction->subaccount_id)
                                    ->where("is_subaccount", true)
                                    ->where("status", Status::ACTIVE)
                                    ->first();
                            } else {
                                $settlement_account = SettlementAccount::where("user_id", $settlementConfiguration->user_id)
                                    ->where("is_subaccount", false)
                                    ->where("status", Status::ACTIVE)
                                    ->first();
                                $website = null;
                            }
                            $settlement_ref = SettlementRef::create(
                                [
                                    "settlement_id" => $settlement->id,
                                    "user_id" => $settlementConfiguration->user_id,
                                    "settlement_account_id" => $settlement_account->id,
                                    "account_number" => $settlement_account->account_number,
                                    "bank" => $settlement_account->bank_code,
                                    "amount" => $transaction->amount,
                                    "status" => Status::PENDING,
                                    "reference" => Helpers::tnxReference(),
                                    "user_token" => $website ? $website->token : null,
                                    "initiated_at" => Carbon::now()
                                ]
                            );

                            DB::table("transactions")
                                ->where("user_id", $settlementConfiguration->user_id)
                                ->whereDate("created_at", $date)
                                ->whereNull("settlement_reference")
                                ->when(!is_null($website), function ($query) use ($website) {
                                    return $query->where("website_id", $website->id);
                                })
                                ->when(is_null($website), function ($query) use ($website) {
                                    return $query->whereNull("website_id");
                                })
                                ->update(
                                    [
                                        "settlement_reference" => $settlement_ref->reference
                                    ]
                                );
                        }
                    });

                    // notify settlement team
                    // notify settlement team
                    SlackNotificationJob::dispatch(
                        "New settlement created for {$settlementConfiguration->user->name} for {$date}",
                        "#settlement-notification"
                    )->onQueue("webhook")->onConnection("webhook");
                }
            }
        }
    }
}
