<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\MozfinTransactionTracking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Http;

class CheckForNewMozfinTransactions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $walletServiceUrl;

    protected string $accountNumber;

    protected $numberOfItems = 20;

    /**
     * 
     */
    protected $maximumNumberOfItems = 100;

    protected $maximumRecursionDepth = 5;

    protected Int $merchantId;

    protected string $mozfinBaseUrl;

    protected string $mozfinAuthenticationKey;

    protected array $merchantTransactions;

    protected string $referenceKey = "UniqueIdentifier";

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($accountNumber, $merchantId)
    {

        $this->mozfinBaseUrl           = config('services.mozfin.base_url');
        $this->mozfinAuthenticationKey = config('services.mozfin.authentication_key');
        $this->walletServiceUrl        = config('services.wallet_service.base_url');
        $this->accountNumber           = $accountNumber;
        $this->merchantId              = $merchantId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {

            $this->testWalletServiceConnection();

            $mozfinTransactionsResponse = $this->getMozfinTransactions($this->numberOfItems);

            $transactionData = $mozfinTransactionsResponse['Message'];

            if ($transactionData && !empty($transactionData)) {

                $creditTransactions = $this->extractCreditTransactions($transactionData);

                $this->merchantTransactions = $creditTransactions;

                $this->processTransactions();
            }
        } catch (\Throwable $th) {
            report($th);
        }

        // Slow down: Sleep for 200 milliseconds
        usleep(200000);
    }

    private function processTransactions()
    {

        // Check if user exists in the tracking log so we get a reference point.
        $mozfinTracking = MozfinTransactionTracking::whereAccountNumber($this->accountNumber)->first();

        if ($mozfinTracking) {

            // We recursively find the last transaction from the history
            $newTransactions = $this->extractNewTransactions($mozfinTracking->reference, $this->numberOfItems);

            // Log last reference to continue from this point on next sweep.
            // if (!empty($newTransactions)) {

            //     MozfinTransactionTracking::where(['account_number' => $this->accountNumber])
            //         ->update(['reference' => $newTransactions[0][$this->referenceKey]]);
            // }
        } else {

            $newTransactions = $this->merchantTransactions;

            // Log the last transaction for next time.
            MozfinTransactionTracking::create([
                'account_number' => $this->accountNumber,
                'reference'      => $newTransactions[0][$this->referenceKey]
            ]);
        }

        // Process new transactions and update last reference
        $this->processNewTransactions($newTransactions);
    }

    private function processNewTransactions(array $transactions)
    {

        foreach ($transactions as $transaction) {

            $amountKobo = $transaction['Amount'];

            $amountNaira = $amountKobo / 100;

            $payload = [
                "amount"        => $amountNaira,
                "accountNumber" => $this->accountNumber,
                "narration"     => $transaction['Narration']
            ];

            $url = sprintf('%s/api/v1/mozfin/complete-manual-spool', $this->walletServiceUrl);

            $response = Http::post($url, $payload)->json();

            dd($response);
        }
    }

    // Return only deposits from transfer
    private function extractCreditTransactions(array $transactions)
    {
        $extracted = [];

        foreach ($transactions as $transaction) {
            if ($transaction['RecordType'] === "Credit" && $transaction['PostingType'] === "ISOPosting") {
                $extracted[] = $transaction;
            }
        }

        return $extracted;
    }

    private function extractNewTransactions(string $reference, int $perPage, int $attempt = 1)
    {
        Log::info($perPage);

        if ($attempt >= $this->maximumRecursionDepth) {
            throw new \Exception(sprintf('Existing reference (%s) not found after maximum attempts.', $reference));
        }

        $newTransactions = [];

        $lastReferenceFound = false;

        foreach ($this->merchantTransactions as $transaction) {

            if ($transaction[$this->referenceKey] === $reference) {

                $lastReferenceFound = true;
                break;
            }

            $newTransactions[] = $transaction;
        }

        // Last reference not found, recursively search to query more data
        if (!$lastReferenceFound) {

            // slow down
            sleep(2);

            $itemsPerPage = $perPage + $this->maximumNumberOfItems;

            $additionalTransactionQuery = $this->getMozfinTransactions($itemsPerPage);

            $additionalTransactionData = $additionalTransactionQuery['Message'];

            $creditTransactions = $this->extractCreditTransactions($additionalTransactionData);

            $this->merchantTransactions = $creditTransactions;

            return $this->extractNewTransactions($reference, $itemsPerPage, ++$attempt);
        }

        return $newTransactions;
    }

    private function testWalletServiceConnection()
    {
        try {
            $walletHealthUrl = sprintf('%s/api/v1', $this->walletServiceUrl);
            Http::timeout(10)->get($walletHealthUrl);
        } catch (\Throwable $th) {
            throw new \Exception('Unable to establish connection with Wallet Service which is a dependency to complete transaction steps.');
        }
    }

    private function getMozfinTransactions($numberOfItems)
    {

        return  [
            "Message" => [
                [
                    "Id" => 329934,
                    "CurrentDate" => "2024-10-03T16:58:24",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "XXXXXXXXXXXXX",
                    "InstrumentNo" => "XXXXXXXXXXXXX",
                    "TransactionDate" => "2024-10-03T00:00:00",
                    "TransactionDateString" => "Thursday, October 3, 2024 12:00 AM",
                    "ReferenceID" => "A2410030029",
                    "Narration" => "Transfer from subaccount 1100046267",
                    "Amount" => 30000,
                    "OpeningBalance" => 5048265,
                    "Balance" => 5068265,
                    "PostingType" => "ISOPosting",
                    "Debit" => "",
                    "Credit" => "200.00",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1007",
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329934,
                    "CurrentDate" => "2024-10-03T16:58:24",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "VH09NYRLGIUL",
                    "InstrumentNo" => "VH09NYRLGIUL",
                    "TransactionDate" => "2024-10-03T00:00:00",
                    "TransactionDateString" => "Thursday, October 3, 2024 12:00 AM",
                    "ReferenceID" => "A2410030026",
                    "Narration" => "Transfer from subaccount 1100046267",
                    "Amount" => 20000,
                    "OpeningBalance" => 5048265,
                    "Balance" => 5068265,
                    "PostingType" => "ISOPosting",
                    "Debit" => "",
                    "Credit" => "200.00",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1007",
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 330029,
                    "CurrentDate" => "2024-10-07T11:49:56",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "020075666010071149550000000000000000000000",
                    "InstrumentNo" => "100711482289",
                    "TransactionDate" => "2024-10-07T00:00:00",
                    "TransactionDateString" => "Monday, October 7, 2024 12:00 AM",
                    "ReferenceID" => "A2410070017",
                    "Narration" => "Mozfin-test|OLASUNKANMI  OYEDEPO|Wema Bank|Eyowel Majiri",
                    "Amount" => 20000,
                    "OpeningBalance" => 49002,
                    "Balance" => 69002,
                    "PostingType" => "ISOPosting",
                    "Debit" => "",
                    "Credit" => "200.00",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1018",
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329942,
                    "CurrentDate" => "2024-10-04T10:22:09",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "020074152410041022080000000000000000000000",
                    "InstrumentNo" => "100410212900",
                    "TransactionDate" => "2024-10-03T00:00:00",
                    "TransactionDateString" => "Thursday, October 3, 2024 12:00 AM",
                    "ReferenceID" => "A2410030033",
                    "Narration" => "Mj|EYOWEL MAJIRI EMMANUEL|GTB|EYOWEL MAJIRI",
                    "Amount" => 20000,
                    "OpeningBalance" => 29002,
                    "Balance" => 49002,
                    "PostingType" => "ISOPosting",
                    "Debit" => "",
                    "Credit" => "200.00",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1018",
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329935,
                    "CurrentDate" => "2024-10-03T16:58:24",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "VH09NYRLGIUL",
                    "InstrumentNo" => "VH09NYRLGIUL",
                    "TransactionDate" => "2024-10-03T00:00:00",
                    "TransactionDateString" => "Thursday, October 3, 2024 12:00 AM",
                    "ReferenceID" => "A2410030026",
                    "Narration" => "Transfer from subaccount 1100046267",
                    "Amount" => 20000,
                    "OpeningBalance" => 49002,
                    "Balance" => 29002,
                    "PostingType" => "ISOPosting",
                    "Debit" => "200.00",
                    "Credit" => "",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1007",
                    "RecordType" => "Debit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329817,
                    "CurrentDate" => "2024-10-03T13:32:57",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => null,
                    "InstrumentNo" => null,
                    "TransactionDate" => "2024-09-30T00:00:00",
                    "TransactionDateString" => "Monday, September 30, 2024 12:00 AM",
                    "ReferenceID" => "AE24093099999",
                    "Narration" => "INTEREST CAPITALIZED FOR Sep-2024- 03900011000004626",
                    "Amount" => 2,
                    "OpeningBalance" => 49000,
                    "Balance" => 49002,
                    "PostingType" => "EndOfDayPosting",
                    "Debit" => "",
                    "Credit" => "0.02",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => null,
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329631,
                    "CurrentDate" => "2024-10-03T13:32:52",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => null,
                    "InstrumentNo" => null,
                    "TransactionDate" => "2024-09-30T00:00:00",
                    "TransactionDateString" => "Monday, September 30, 2024 12:00 AM",
                    "ReferenceID" => "AE24093099999",
                    "Narration" => "SMS Charge for Sep-2024",
                    "Amount" => 1000,
                    "OpeningBalance" => 50000,
                    "Balance" => 49000,
                    "PostingType" => "EndOfDayPosting",
                    "Debit" => "10.00",
                    "Credit" => "",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => null,
                    "RecordType" => "Debit",
                    "ProductInfo" => null
                ],
                [
                    "Id" => 329353,
                    "CurrentDate" => "2024-09-30T14:11:53",
                    "IsReversed" => false,
                    "ReversalReferenceNo" => null,
                    "WithdrawableAmount" => 0,
                    "UniqueIdentifier" => "020071598009301411530000000000000000000000",
                    "InstrumentNo" => "93014114300",
                    "TransactionDate" => "2024-09-30T00:00:00",
                    "TransactionDateString" => "Monday, September 30, 2024 12:00 AM",
                    "ReferenceID" => "A2409300026",
                    "Narration" => "Transfer|EYOWEL MAJIRI EMMANUEL|GTB|EYOWEL MAJIRI",
                    "Amount" => 50000,
                    "OpeningBalance" => 0,
                    "Balance" => 50000,
                    "PostingType" => "ISOPosting",
                    "Debit" => "",
                    "Credit" => "500.00",
                    "IsCardTransation" => false,
                    "AccountNumber" => null,
                    "ServiceCode" => "1018",
                    "RecordType" => "Credit",
                    "ProductInfo" => null
                ]
            ],
            "TransactionTrackingRef" => null,
            "Page" => null
        ];

        // $url = sprintf(
        //     "BankOneWebAPI/api/Account/GetTransactions/2?authToken=%s&accountNumber=%s",
        //     urlencode($this->mozfinAuthenticationKey),
        //     urlencode($this->accountNumber),
        //     urlencode($numberOfItems),
        // );

        // $response = Http::withHeaders([
        //     "Content-Type" => "application/json",
        //     "cache-control" => "no-cache"
        // ])->baseUrl($this->mozfinBaseUrl)
        //     ->get($url);


        // if ($response->ok()) {
        //     return $response->json();
        // }
    }
}
