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

    /**
     * @var string URL connecting wallet service
     */
    protected string $walletServiceUrl;

    /**
     * @var string string to ensure request comes from cron service
     */
    protected string $walletServiceConnectionKey;

    /**
     * @var string current mozfin account number being processed
     */
    protected string $accountNumber;

    /**
     * @var int number of items to fetch while quering account trasactions on mozfin
     */
    protected $numberOfItems = 20;

    /**
     * @var int maximum increment with recursively searching for transaction
     */
    protected $maximumItemsIncrement = 100;

    /**
     * @var int Determines when the recursion breaks.
     */
    protected $maximumRecursionDepth = 5;

    /**
     * @var int ID of the merchant that the virtual account was created under their account
     */
    protected Int $merchantId;

    /**
     * @var string URL to mozfin bank
     */
    protected string $mozfinBaseUrl;

    /**
     * @var string authentication key for connecting to mozfin bank
     */
    protected string $mozfinAuthenticationKey;

    /**
     * @var array array of transactions for the user account
     */
    protected array $merchantTransactions;

    /**
     * @var str key that holds the reference for mozfin transactions uniqueness
     */
    protected string $referenceKey = "InstrumentNo";

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($accountNumber, $merchantId)
    {

        $this->mozfinBaseUrl              = config('services.mozfin.base_url');
        $this->mozfinAuthenticationKey    = config('services.mozfin.authentication_key');
        $this->walletServiceUrl           = config('services.wallet_service.base_url');
        $this->walletServiceConnectionKey = config('services.wallet_service.connection_key');
        $this->accountNumber              = $accountNumber;
        $this->merchantId                 = $merchantId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Log::debug(sprintf('Checking for Mozfin transactions for account: %s', $this->accountNumber));

        try {


            $this->testWalletServiceConnection();

            $mozfinTransactionsResponse = $this->getMozfinTransactions($this->numberOfItems);

            $transactionData = $mozfinTransactionsResponse['Message'];

            if ($transactionData && !empty($transactionData)) {

                $creditTransactions = $this->extractCreditTransactions($transactionData);

                $this->merchantTransactions = $creditTransactions;

                $this->processTransactions();
            } else {

                Log::debug(sprintf('No new transactions found for account number: %s ', $this->accountNumber));
            }
        } catch (\Throwable $th) {
            report($th);
        }

        // Slow down: Sleep for 200 milliseconds
        usleep(200000);
    }

    private function processTransactions()
    {
        if (empty($this->merchantTransactions)) {

            Log::debug(sprintf('No new transactions after filtering credit for account: %s', $this->accountNumber));

            return;
        }

        // Check if user exists in the tracking log so we get a reference point.
        $mozfinTracking = MozfinTransactionTracking::whereAccountNumber($this->accountNumber)->first();

        if ($mozfinTracking) {

            Log::debug(sprintf('Account number (%s) previously queried. Fetching new transactions from last point.', $this->accountNumber));

            // We recursively find the last transaction from the history
            $newTransactions = $this->extractNewTransactions($mozfinTracking->reference, $this->numberOfItems);

            // Log last reference to continue from this point on next query.
            if (!empty($newTransactions)) {

                Log::debug(sprintf('Updating reference for account number: %s ', $this->accountNumber));

                MozfinTransactionTracking::where(['account_number' => $this->accountNumber])
                    ->update(['reference' => $newTransactions[0][$this->referenceKey]]);
            }
        } else {

            Log::debug(sprintf('Creating new reference for account number: %s ', $this->accountNumber));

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
                "narration"     => $transaction['Narration'],
                "reference"     => $transaction['InstrumentNo']
            ];

            $header = [
                'Connection-Key' => $this->walletServiceConnectionKey,
                'Content-Type'   => 'application/json',
                'Accept'         => 'application/json',
                'Cache-Control'  => 'no-cache'
            ];

            $url = sprintf('%s/mozfin/process-manual-mozfin-transactions', $this->walletServiceUrl);

            Http::withHeaders($header)->post($url, $payload)->json();
        }

        Log::info(sprintf("Processed %s new transactions", count($transactions)));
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
            sleep(1);

            $itemsPerPage = $perPage + $this->maximumItemsIncrement;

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
        Log::debug('Testing wallet service connection...');
        $exceptionMessage = 'Unable to establish connection with Wallet Service which is a dependency to complete transaction steps.';
        try {
            $walletHealthUrl = sprintf('%s/api/v1', $this->walletServiceUrl);

            $response = Http::timeout(10)->get($walletHealthUrl);

            if (!$response->ok()) {

                throw new \Exception($exceptionMessage);
            }

            Log::debug('Wallet service connection ok!');
        } catch (\Throwable $th) {
            Log::error('Wallet service connection failed!');
            throw new \Exception($exceptionMessage);
        }
    }

    private function getMozfinTransactions($numberOfItems)
    {
        if (config('app.env') !== 'production') {
            return [
                'Message' => []
            ];
        }

        $url = sprintf(
            "BankOneWebAPI/api/Account/GetTransactions/2?authToken=%s&accountNumber=%s",
            urlencode($this->mozfinAuthenticationKey),
            urlencode($this->accountNumber),
            urlencode($numberOfItems),
        );

        $response = Http::withHeaders([
            "Content-Type" => "application/json",
            "cache-control" => "no-cache"
        ])->baseUrl($this->mozfinBaseUrl)
            ->get($url);

        return $response->json();
    }
}
