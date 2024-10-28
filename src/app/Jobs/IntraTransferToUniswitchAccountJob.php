<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\MozfinInternalTransaction;
use App\Models\Transaction;
use App\Trait\SystemTraits;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class IntraTransferToUniswitchAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, SystemTraits;

    protected MozfinInternalTransaction $moxfinTransaction;

    protected string $token;

    protected string $baseUrl;

    protected PendingRequest $httpCLient;

    /**
     * Create a new job instance.
     */
    public function __construct(MozfinInternalTransaction $moxfinTransaction)
    {
        $this->moxfinTransaction = $moxfinTransaction;
        $this->token             = config('services.mozfin.authentication_key');
        $this->baseUrl           = config('services.mozfin.base_url');
    }


    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->httpCLient = Http::withHeaders([
            "Content-Type" => "application/json",
            "cache-control" => "no-cache"
        ])->baseUrl($this->baseUrl);

        $transaction = Transaction::find($this->moxfinTransaction->transaction_id);

        $fromAcountNumber = $transaction->virtual_account_number;

        $accountEnquiry = $this->accountEnquiry($fromAcountNumber);

        if ($accountEnquiry['ResponseStatus'] === 'Failed') {

            $message = $accountEnquiry['ResponseDescription'] ?? 'Account not found';

            $this->failedTransferState($message);

            return;
        }

        $accountBalanceKobo = floatval($accountEnquiry['AvailableBalance']);

        // Minus N200 (20000 kobo) which is the minimum balance on Mozfin.
        $actualTransferableBalance = $accountBalanceKobo - 20000;

        if ($actualTransferableBalance > 0) {

            // Initiate transfer 
            $transfer = $this->intraTransfer($fromAcountNumber, $this->moxfinTransaction->toAccount, $actualTransferableBalance);

            if ($transfer['ResponseCode'] === "00") {

                $this->moxfinTransaction->status = Status::SUCCESSFUL;
                $this->moxfinTransaction->gateway_message = $transfer['ResponseMessage'];
                $this->moxfinTransaction->processor_reference = $transfer['Reference'];
                $this->moxfinTransaction->save();
            } else {

                $message = $transfer['ResponseMessage'] ?? 'Error';

                $this->moxfinTransaction->status = Status::FAILED;
                $this->moxfinTransaction->gateway_message = $message;
                $this->moxfinTransaction->save();
            }
        } else {

            $this->moxfinTransaction->status = Status::FAILED;
            $this->moxfinTransaction->gateway_message = $actualTransferableBalance . " is below transferable amount.";
            $this->moxfinTransaction->save();

        }
    }

    private function intraTransfer($fromAccount, $toAccount, $amount)
    {
        $url = "thirdpartyapiservice/apiservice/CoreTransactions/LocalFundsTransfer";

        $data = [
            "Amount"             => $amount,
            "Fee"                => "0",
            "FromAccountNumber"  => $fromAccount,
            "ToAccountNumber"    => $toAccount,
            "RetrievalReference" => $this->moxfinTransaction->reference,
            "Narration"          => sprintf("Intra-transfer from %s to %s ", $fromAccount, $toAccount),
            "AuthenticationKey"  => $this->token
        ];

        $response = $this->httpCLient->post($url, $data);

        $this->logAPICall("POST - " . $url, $data, $response->body(), 'Mozfin');

        return $response;
    }

    private function accountEnquiry(string $accountNumber)
    {
        $payload = [
            "AccountNo"          => $accountNumber,
            "AuthenticationCode" => $this->token
        ];
        $response = $this->httpCLient->post('thirdpartyapiservice/apiservice/Account/AccountEnquiry', $payload);


        return $response->json();
    }

    private function failedTransferState($message)
    {
        $this->moxfinTransaction->status = Status::FAILED;
        $this->moxfinTransaction->gateway_message = $message;
        $this->moxfinTransaction->save();
    }
}
