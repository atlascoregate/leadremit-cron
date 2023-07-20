<?php

namespace App\Http\Requests\Api\Checkout;

use App\Http\Requests\Api\ApiRequest;


class CheckoutLinkRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'ussd' => 'required',
        ];
    }
}
