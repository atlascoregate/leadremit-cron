<?php

namespace App\Jobs;

use App\Enum\Status;
use App\Models\Mandate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class UpdateNDDWorkflowStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $mandates = Mandate::where('status', Status::PENGING_ACTIVATION)->get();
        foreach ($mandates as $mandate) {
            $response = $this->getWorkflowStatus($mandate->mandate_code);
            dd($response);
        }
    }

    public function getWorkflowStatus($mandate_code)
    {
        $token = $this->getNDDToken();

        try {
            $endpoint = env('NDD_BASE_URL') . "/MandateRequest/MandateStatus?MandateCode=" . $mandate_code;
            $header = [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-type' => 'application/json',
            ];

            return Http::withHeaders($header)->asJson()->get($endpoint)->object();
        } catch (\Throwable $th) {
            return [];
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
            return [];
        }
    }
}
