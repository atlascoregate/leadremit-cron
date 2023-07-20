<?php

namespace App\Http\Requests\Api\Checkout;

use App\Http\Requests\Api\ApiRequest;


class InitiateCheckoutRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'amount' => 'required',
            'order_id' => 'required',
        ];
    }
}
