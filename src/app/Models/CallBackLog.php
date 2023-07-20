<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CallBackLog extends Model
{
    use HasFactory;

    public static function log($transaction,$endpoint,$request, $response, $status)
    {
        $call_back = new Self();
        $call_back->reference = $transaction?->reference;
        $call_back->user_id = $transaction?->user_id;
        $call_back->endpoint = $endpoint;
        $call_back->request = json_encode($request);
        $call_back->response =  json_encode($response);
        $call_back->delivery_status = $status;
        $call_back->save();
    }
}
