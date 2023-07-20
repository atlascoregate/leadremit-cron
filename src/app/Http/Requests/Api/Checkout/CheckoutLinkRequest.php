<?php

namespace App\Http\Requests\Api\Checkout;

use App\Http\Requests\Api\ApiRequest;


class CheckoutLinkRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'business_name' => 'required',
            'business_logo' => 'required',
            'redirect_url' => 'required|url',
        ];
    }
}
