<?php

namespace App\Services;

use App\Enum\Status;
use App\Enum\TransactionStatus;
use App\Enum\TransactionTypes;
use App\Models\Mandate;
use App\Models\Transaction;
use App\Utilities\Utility;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MandateService
{
    public $mandate_url;

    public function __construct()
    {
        $this->mandate_url = env('MANDATE_MIDDLEWARE_URL');
    }

    public function run()
    {
        $token = $this->getNDDToken();
        if ($token != []) {
            //$mandates = Mandate::where('status', Status::PENGING_ACTIVATION)->get();
            $mandates = Mandate::where('id', 93)->get();
            foreach ($mandates as $mandate) {
                $response = config('app.env') == 'production' ? $this->getWorkflowStatus($mandate->mandate_code, $token) : $this->getMockWorkflowStatus($mandate->mandate_code);
                if ($response->responseCode == '00' && $response->data->workflowStatus == "Biller Authorized") {
                    $this->handleWorkflowResponse($response, $mandate);
                }
            }
        }
    }

    public function getWorkflowStatus($mandate_code, $token)
    {
        try {
            $endpoint = env('NDD_BASE_URL') . "/MandateRequest/MandateStatus?MandateCode=" . $mandate_code;
            $header = [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-type' => 'application/json',
            ];

            return Http::withHeaders($header)->asJson()->get($endpoint)->object();
        } catch (\Throwable $th) {
            Log::error("failed ndd workflow status response " . $th->getMessage());
            return ["error" => $th->getMessage()];

        }
    }

    public function getNDDToken()
    {
        $data = [
            "client_id" => env('NDD_CLIENT_ID'),
            "client_secret" => env('NDD_CLIENT_SECRET'),
            "scope" => env('NDD_SCOPE'),
            "grant_type" => "client_credentials"
        ];
        try {
            $endpoint = env('NDD_RESET_URL');
            $header = [
                'apikey' => env('NDD_API_KEY'),
                'Content-type' => 'application/x-www-form-urlencoded',
            ];
            $response = Http::asForm()->withHeaders($header)->post($endpoint, $data, [])->object();
            return $response->access_token;
        } catch (\Throwable $th) {
            // Log::error("failed ndd token response " . $th->getMessage());
            //return ["error" => $th->getMessage()];
            return "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImtpZCI6IkpETmFfNGk0cjdGZ2lnTDNzSElsS
            TN4Vi1JVSJ9.eyJhdWQiOiJkNWZmMTgyZi02MWQxLTRmOGUtYmNiMS02OGY2OGJiYjRkZTAiLCJpc3MiO
            iJodHRwczovL2xvZ2luLm1pY3Jvc29mdG9ubGluZS5jb20vMjc5YzdiMWItYmEwNi00MjdiLWE2ODEtYz
            hhNTQ5MmQyOTNkL3YyLjAiLCJpYXQiOjE3NDIzODcyNjQsIm5iZiI6MTc0MjM4NzI2NCwiZXhwIjoxNzQ
            yMzkxMTY0LCJhaW8iOiJrMlJnWU5EVytubDJ1Y2REVnZ2OElrM1BjM1VzU211TUQxUzUxUlVvelA5UmI1
            cWQreFFBIiwiYXpwIjoiZDVmZjE4MmYtNjFkMS00ZjhlLWJjYjEtNjhmNjhiYmI0ZGUwIiwiYXpwYWNyI
            joiMSIsInJoIjoiMS5BWUlBRzN1Y0p3YTZlMEttZ2NpbFNTMHBQUzhZXzlYUllZNVB2TEZvOW91N1RlQ0
            NBQUNDQUEuIiwidGlkIjoiMjc5YzdiMWItYmEwNi00MjdiLWE2ODEtYzhhNTQ5MmQyOTNkIiwidXRpIjo
            iMXVOV0p0ZGxXMEs5SktTTUpEb1VBQSIsInZlciI6IjIuMCJ9.U9huon6jQFgyJoyc6OOcGH9bAfhi1Is
            DGTlY14z8L3qTgXCgolWH6Zg6kdMq9RfLe0aTCvfXY_oXAg0i4vsaqdOz-2oJTRk9vOV1IVldNFUWKQM8
            -2ENpww588v5as8w6mHPcZVWXgpQYGP2uG3L3sHuGa18ZNvdRq-xbrZIEA-UVhQjcawzVQCWpfP98wQoj
            4cTvmXJxqk4LsdWQOwHNZXWCwZonP8sp6hu7hbdnc7Pe-v7DldPqg7X3Qs4VHNsVmqbjcahzB1jAa6AYB
            0bY0mgRHQM5N8aI6JcSegXq5Sw1hrCAdJrLwSHgRJNKrp1jm_i-BloKhc-ZPN6TBoSFw";
        }
    }

    public function handleWorkflowResponse($response, $mandate)
    {
        if ($response->responseCode == '00') {
            //if ("") {
                $data = $this->getMandatePaymentData($mandate);
                $transfer_response = config('app.env') == 'production' ? $this->transferFunds($data) : $this->getMockTransferResponse($data);
                if($transfer_response->responseCode == "00"){
                    $this->handleTransferResponse($transfer_response, $mandate);
                }
            //}
        }
    }

    public function getMandatePaymentData($mandate)
    {
        $beneficiary_account = $mandate->user->defaultAccount();
        $data = [
            "amount" => $mandate->amount,
            "beneficiaryAccountName" => $beneficiary_account->account_name,
            "beneficiaryAccountNumber" => $beneficiary_account->account_number,
            "beneficiaryBankVerificationNumber" => "22222222226",
            "beneficiaryKYCLevel" => "1",
            "channelCode" => "1",
            "originatorAccountName" => $mandate->account_name,
            "originatorAccountNumber" => $mandate->account_number,
            "originatorKYCLevel" => "1",
            "mandateReferenceNumber" => $mandate->mandate_code,
            "paymentReference" => Utility::generateTransactionReference(),
            "transactionLocation" => "1.38716,3.05117",
            "originatorNarration" => "Payment for mandate with mandate code " . $mandate->mandate_code,
            "beneficiaryNarration" => "Payment for mandate with mandate code " . $mandate->mandate_code,
            "billerId" => $mandate->product->biller->biller_id,
            "destinationInstitutionCode" => $beneficiary_account->bank_code,
            "sourceInstitutionCode" => $mandate->bank_code,
            "transactionId" => $beneficiary_account->bank_code.date('yymmddhhmmss').rand("000000000001", "999999999999"),
            "originatorBankVerificationNumber" => "33333333333",
            "nameEnquiryRef" => "999999191106195503191106195503",
            "InitiatorAccountName" => $mandate->account_name,
            "InitiatorAccountNumber" => $mandate->account_number
        ];
        return $data;
    }

    public function transferFunds($data)
    {
        try {
            $endpoint = $this->mandate_url . "/transfers/transfer";
            $header = [
                'Authorization' => 'Basic ' . env('NIBSS_MIDDLEWARE_TOKEN'),
                'Accept' => 'application/json',
                'Content-type' => 'application/json',
            ];
            $response = Http::withHeaders($header)->asJson()->post($endpoint, $data, [])->object();
            return json_decode(json_encode($response), true);
        } catch (\Throwable $th) {
            return [];
        }
    }

    public function handleTransferResponse($response, $mandate)
    {
        if (isset($response["responseCode"]) && isset($response["sessionID"]) && $response["responseCode"] == "00") {
            $transaction = $this->createTransaction($response, $mandate);

            AccountingService::creditWallet($transaction, $mandate->user);

            $mandate->last_paid_at = $transaction->created_at;
            $mandate->save();
        }
    }

    public function createTransaction($response, $mandate)
    {
        $data = [
            'reference' => Utility::generateTransactionReference(),
            'user_id' => $mandate->user->id,
            'amount' => $mandate->amount,
            'net_amount' => $mandate->amount,
            'charge' => 0,
            'status' => TransactionStatus::PENDING,
            'transaction_type' => TransactionTypes::COLLECTION,
            'sender_name' => $mandate->account_name,
            'sender_bank_code' => $mandate->bank_code,
            'sender_account_number' => $mandate->account_number,
            'narration' => "Payment for emandate",
            'customer_reference' => null,
            'enable_webhook' => $mandate->user->enable_webhook,
            'channel' => "mandate",
            'extras' => [
                "mandate_id" => $mandate->id
            ],
            'session_id' => $response['sessionID']
        ];
        return Transaction::logTransaction($data);
    }

    public function checkIfPaymentIsDue($mandate) {
        if($mandate->last_paid_at) return true;
        $duration = $mandate->frequency . " " . $mandate->frequency_type;
        $duration = date('Y-m-d h:i:s', strtotime($duration));
        //think about this more, this is wrong
        if($duration <= $mandate->last_paid_at){
            return true;
        }
        return false;
    }

    public function getMockWorkflowStatus($mandate_code) {
        return json_decode('{
                "responseMessage": "Success",
                "responseCode": "00",
                "data": {
                    "mandateCode": "'. $mandate_code . '",
                    "accountName": "Jane Doe",
                    "accountNumber": "2222222222",
                    "mandateStatus": "Active",
                    "workflowStatus": "Biller Authorized",
                    "rejectionReason": "Others",
                    "rejectionComment": "Expired e-mandate"
                }
            }');
    }

    public function getMockTransferResponse($data) {
        return json_encode([
            "responseCode" => "00",
            "sessionID" => "999999220608140828280645462287",
            "transactionId" => $data['transactionId'],
            "channelCode" => "1",
            "nameEnquiryRef" => $data['destinationInstitutionCode'],
            "destinationInstitutionCode" => $data['destinationInstitutionCode'],
            "beneficiaryAccountName" => $data['beneficiaryAccountName'],
            "beneficiaryAccountNumber" => $data['beneficiaryAccountNumber'],
            "beneficiaryKYCLevel" => "1",
            "beneficiaryBankVerificationNumber" => $data['beneficiaryBankVerificationNumber'],
            "originatorAccountName" => $data['originatorAccountName'],
            "originatorAccountNumber" => $data['originatorAccountNumber'],
            "originatorBankVerificationNumber" => $data['originatorBankVerificationNumber'],
            "originatorKYCLevel" => "1",
            "transactionLocation" => "1.38716,3.05117",
            "narration" => $data['originatorNarration'],
            "paymentReference" => "NIPMINI/EBILLSPAY/".$data['paymentReference'],
            "amount" => $data['amount']
        ]);
    }
}
