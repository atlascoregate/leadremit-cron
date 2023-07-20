<?php

namespace App\Http\Requests\Api\Checkout;

use App\Http\Requests\Api\ApiRequest;


class ProcessCardPaymentRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'amount' => 'required',
            'card.cvv' => 'required',
            'payment_reference' => 'required|exists:payment_links,reference',
            'card.card_number' => 'required',
            'card.expiry_year' => 'required',
            'card.expiry_month' => 'required',
        ];
    }
}
