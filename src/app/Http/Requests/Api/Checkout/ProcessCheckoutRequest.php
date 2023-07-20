<?php

namespace App\Http\Requests\Api\Checkout;

use App\Http\Requests\Api\ApiRequest;


class ProcessCheckoutRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'amount' => 'required',
            'card.cvv' => 'required',
            'card.card_number' => 'required',
            'card.expiry_year' => 'required',
            'card.expiry_month' => 'required',
        ];
    }
}
