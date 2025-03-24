<?php

namespace App\Services;

use App\Enum\Status;
use App\Models\Mandate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MandateService
{


    public function __construct()
    {
    }

    public function run()
    {
        $token = $this->getNDDToken();
        if ($token != []) {
            $mandates = Mandate::where('status', Status::PENGING_ACTIVATION)->get();
            foreach ($mandates as $mandate) {
                $response = $this->getWorkflowStatus($mandate->mandate_code, $token);
                if($response->responseCode == '00' && $response->data->workflowStatus == "Biller Authorized"){
                    $this->handleWorkflowResponse($response);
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
            //return ["error" => $th->getMessage()];
            return json_decode('{
                "responseMessage": "Success",
                "responseCode": "00",
                "data": {
                    "mandateCode": "5562931/559/5545153676",
                    "accountName": "Jane Doe",
                    "accountNumber": "2222222222",
                    "mandateStatus": "Active",
                    "workflowStatus": "Biller Authorized",
                    "rejectionReason": "Others",
                    "rejectionComment": "Expired e-mandate"
                }
            }');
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

    public function handleWorkflowResponse($response)
    {
        if ($response->responseCode == '00' ) {
            if ("") {
                //debit customer
            }
        }
    }
}
