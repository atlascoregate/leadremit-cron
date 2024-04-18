<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Enum\TransactionType;
use App\Models\RefundLog;
use App\Models\Transaction;
use App\Models\VirtualAccountRefundSetting;
use App\Trait\ApiSecretTrait;
use App\Utilities\Helpers;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class VirtualAccountTransactionRefundJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ApiSecretTrait;

    const DEFAULT_WAIT_TIME = 30; // This is thew default time in minutes the system waits before initiating a refund when there is no user settings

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
        $transactions = Transaction::where("transaction_type", TransactionType::COLLECTION)
                                    ->where("payment_type", TransactionType::VIRTUAL_ACCOUNT)
                                    ->where("status", Status::FAILED)
                                    ->where("refunded", false)
                                    ->where("schedule_for_refund", true)
                                    ->take(5)
                                    ->get();
        foreach ($transactions as $transaction) {
            $setting = VirtualAccountRefundSetting::where("user_id", $transaction->user_id)->where("status", Status::ACTIVE)->first();
            if (!$setting) {
                RefundLog::create(
                    [
                        "transaction_id" => $transaction->id,
                        "extras" => "Merchant not configured for refund"
                    ]
                );
            } else {
                $time_to_wait = $setting->configuration['time'];
                if (Carbon::now()->diffInMinutes(Carbon::parse($transaction->created_at)) >= $time_to_wait) {
                    $endpoint = env("DISBURSEMENT_BASE_URL") . "/queue-disburse";
                    $bankDetails = $transaction->getBankDetails();
                    $body = [
                        "bank_code" => $bankDetails['bank_code'],
                        "amount" => $transaction->net_amount,
                        "account_number" => $bankDetails['account_number'],
                        "narration" => "Refund for {$transaction->tag} transaction",
                        "customer_reference" => Helpers::tnxReference(),
                        "parent_transaction" => $transaction->id,
                        "parent_transaction_type" => TransactionType::VIRTUAL_ACCOUNT
                    ];

                    $header = [
                        "api-key" => $this->decryptKey($transaction->user->secret_key),
                        "Content-Type" => "application/json",
                        "Accept" => "application/json"
                    ];
                    return $this->makeRequest("POST", $endpoint, $header, $body, $transaction);
                }
            }
        }
    }

    private function makeRequest($method, $endpoint, $header, $body, $transaction)
    {
        try {
            $client = new Client();
            $request = $client->{$method}(
                $endpoint,
                [
                    'json' => $body,
                    'headers' => $header,
                ]
            );
            $response = $request->getBody()->getContents();
            RefundLog::create(
                [
                    "transaction_id" => $transaction->id,
                    "request" => $body,
                    "response" => $response
                ]
            );
            return json_decode($response);
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $response = $e->getResponse();
                $code = $response->getStatusCode();
                $body = json_decode((string) $response->getBody());
                $header = json_decode($response->getHeader('Content-Type')[0]) ?? [];
                return response()->json($body, $code, $header);
            }
            RefundLog::create(
                [
                    "transaction_id" => $transaction->id,
                    "request" => $body,
                    "response" => [$e->getMessage(), $e->getTraceAsString()]
                ]
            );
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        } catch (ConnectException $e) {
            RefundLog::create(
                [
                    "transaction_id" => $transaction->id,
                    "request" => $body,
                    "response" => [$e->getTraceAsString()]
                ]
            );
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 502);
        } catch (Exception $e) {
            RefundLog::create(
                [
                    "transaction_id" => $transaction->id,
                    "request" => $body,
                    "response" => [$e->getTraceAsString()]
                ]
            );
            return response()->json([
                'success' => false,
                'message' =>  $e->getMessage()
            ], 500);
        }
    }
}
