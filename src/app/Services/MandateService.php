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
            Log::info("processing mandate with id " . $mandate->id);
            //  find out if biller authourized is what we need

            if (strtotime(now()) < strtotime($mandate->start_date)) continue;
            if (!$this->checkIfPaymentIsDue($mandate)) continue;

            try {
                if ($mandate->status == Status::PENDING_ACTIVATION) {
                    Log::info("getting workflow status for mandate with id " . $mandate->id);
                    $response = config('app.env') == 'production' ? $this->getWorkflowStatus($mandate->mandate_code) : $this->getMockWorkflowStatus($mandate->mandate_code);
                    if ($response->responseCode == '00' && isset($response->data->rejectionReason)) {
                        $mandate->status = Status::REJECTED;
                        $mandate->mandate_status = $response->data->workflowStatus;
                        $mandate->rejection_reason = $response->data->rejectionReason;
                        $mandate->save();
                    };

                    if ($response->responseCode != '00' || $response->data->workflowStatus != "Biller Authorized") continue;
                    $mandate->mandate_status = $response->data->workflowStatus;
                    $mandate->status = Status::ACTIVE;
                    $mandate->save();
                }

                $data = $this->getMandatePaymentData($mandate);
                Log::info("about to transfer funds for mandate with id " . $mandate->id);

                $transfer_response = config('app.env') == 'production' ? $this->transferFunds($data) : $this->getMockTransferResponse($data);
                if ($transfer_response->responseCode == "00") {
                    Log::info("successful funds transfer for mandate with id " . $mandate->id);
                    $transaction = $this->createTransaction($mandate);
                    $result = $this->handleTransferResponse($transfer_response, $mandate, $transaction);
                }
            } catch (\Throwable $th) {
                Log::error("mandate payment for reference: " . $mandate->reference . " failed with error " . $th->getMessage());
            }
        }
        return;
    }

    public function getWorkflowStatus($mandate_code)
    {
        try {
            $endpoint = $this->mandate_url . "/mandate/status?codes=" . $mandate_code;
            $header = [
                'Authorization' => 'Basic ' . env('NIBSS_MIDDLEWARE_TOKEN'),
                'Accept' => 'application/json',
                'Content-type' => 'application/json',
            ];

            return Http::withHeaders($header)->asJson()->get($endpoint)->object();
        } catch (\Throwable $th) {
            Log::error("failed ndd workflow status response " . $th->getMessage());
            return [];
        }
    }

    public function getMandatePaymentData($mandate)
    {
        Log::info("getting Mandate Payment Data for mandate with id " . $mandate->id);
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
            $response = Http::withHeaders($header)->asJson()->post($endpoint, $data)->object();
            return $response;
        } catch (\Throwable $th) {
            Log::error("failed ndd transfer funds response " . $th->getMessage());
            return [];
        }
    }

    public function handleTransferResponse($response, $mandate, $transaction)
    {
        Log::info("handling Transfer Response for mandate with id " . $mandate->id);
        if (isset($response->responseCode) && $response->responseCode == "00") {
            try {
                $transaction->status = TransactionStatus::SUCCESSFUL;
                $transaction->session_id = $response->sessionID ?? null;
                $transaction->extras = json_encode([
                    "mandate_id" => $mandate->id
                ]);
                $transaction->save();

                Log::info("about to credit wallet for mandate with id " . $mandate->id);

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
                Log::error("mandate service error:: " . $th->getMessage());
                return false;
            }
        }

        return false;
    }

    public function createTransaction($mandate)
    {
        Log::info("about to create transaction for mandate with id " . $mandate->id);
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
        if (date("Y-m-d h:i:s") >= $mandate->start_date && $mandate->next_payment_date == null) return true;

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
                    "mandateStatus": "Active",
                    "workflowStatus": "Biller Authorized"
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
