<?php

namespace App\Services;

use App\Enum\Channel;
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
            $mandates = Mandate::whereDate('start_date', '<=', date("Y-m-d"))
            ->whereDate('end_date', '>=', date("Y-m-d"))
            ->where(function($query) {
                $query->whereNotNull('end_date')
            ->orWhereColumn('end_date', ">", "next_payment_date");
            })
            ->where(function($query) {
                $query->where('status', Status::PENDING_ACTIVATION)
            ->orWhere('status', Status::ACTIVE);
            })

            ->get();
            $count = 0;
            foreach ($mandates as $mandate) {
                //  find out if biller authourized is what we need

                if (strtotime(now()) < strtotime($mandate->start_date)) continue;
                if (!$this->checkIfPaymentIsDue($mandate)) continue;

                if ($mandate->status == Status::PENDING_ACTIVATION) {
                    $response = config('app.env') == 'production' ? $this->getWorkflowStatus($mandate->mandate_code, $token) : $this->getMockWorkflowStatus($mandate->mandate_code);
                    if ($response->responseCode != '00' || $response->data->mandateStatus != "Biller Authorized") continue;
                    $mandate->mandate_status = $response->data->mandateStatus;
                    $mandate->status = Status::ACTIVE;
                    $mandate->save();
                }
                $data = $this->getMandatePaymentData($mandate);
                $transfer_response = config('app.env') == 'production' ? $this->transferFunds($data) : $this->getMockTransferResponse($data);
                if ($transfer_response->responseCode == "00") {
                    $transaction = $this->createTransaction($mandate);
                    $result = $this->handleTransferResponse($transfer_response, $mandate, $transaction);
                    $count++;
                }
            }
        }
        Log::info("count:: " . $count);
        return;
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

    // public function handleWorkflowResponse($mandate)
    // {
    //     //if ("") {
    //     $data = $this->getMandatePaymentData($mandate);

    //     $transfer_response = config('app.env') == 'production' ? $this->transferFunds($data) : $this->getMockTransferResponse($data);
    //     if ($transfer_response->responseCode == "00") {
    //         $this->handleTransferResponse($transfer_response, $mandate);
    //     }
    //     //}
    //     return;
    // }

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
            "transactionId" => $beneficiary_account->bank_code . date('yymmddhhmmss') . rand("000000000001", "999999999999"),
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

    public function handleTransferResponse($response, $mandate, $transaction)
    {
        if (isset($response->responseCode) && $response->responseCode == "00") {
            try {
                $transaction->status = TransactionStatus::SUCCESSFUL;
                $transaction->session_id = $response->sessionID ?? null;
                $transaction->extras = json_encode([
                    "mandate_id" => $mandate->id
                ]);
                $transaction->save();

                AccountingService::creditWallet($transaction, $mandate->user);

                $duration = $mandate->frequency . " " . $mandate->frequency_type;
                $current_date = date("Y-m-d h:i:s");

                if ($mandate->next_payment_date == null) {
                    $next_date = $current_date;
                } else {
                    $next_date = $mandate->next_payment_date;
                }

                $date = date_add(date_create($next_date), date_interval_create_from_date_string($duration));
                $mandate->next_payment_date = date_format($date, "Y-m-d h:i:s");
                $mandate->save();
                return $transaction;
            } catch (\Throwable $th) {
                Log::info("mandate service error:: " . $th->getMessage());
                return false;
            }
        }

        return false;
    }

    public function createTransaction($mandate)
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
            'chanel' => Channel::MANDATE,
            'type' => TransactionTypes::COLLECTION
        ];
        return Transaction::logTransaction($data);
    }

    public function checkIfPaymentIsDue($mandate)
    {
        if ($mandate->next_payment_date == null) return true;

        if (date("Y-m-d h:i:s") >= $mandate->next_payment_date) {
            return true;
        }
        return false;
    }

    public function getMockWorkflowStatus($mandate_code)
    {
         return json_decode('{
                "responseMessage": "Success",
                "responseCode": "00",
                "data": {
                    "mandateCode": "' . $mandate_code . '",
                    "accountName": "Jane Doe",
                    "accountNumber": "2222222222",
                    "mandateStatus": "Biller Authorized"
                }
            }');
    }

    public function getMockRejectionWorkflowStatus($mandate_code)
    {
        return json_decode('{
                "responseMessage": "Success",
                "responseCode": "00",
                "data": {
                    "accountName": "rrhfyinooj",
                    "mandateCode": ' . $mandate_code . ',
                    "accountNumber": "6250733403",
                    "mandateStatus": "Biller Initiated",
                    "rejectionReason": "Customer declined",
                    "rejectionComment": "Kindly reject request. Customer says she wishes to discontinue processing saying she has another request"
                }
            }');
    }

    public function getMockTransferResponse($data)
    {
        return json_decode(json_encode([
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
            "paymentReference" => "NIPMINI/EBILLSPAY/" . $data['paymentReference'],
            "amount" => $data['amount']
        ]));
    }
}
