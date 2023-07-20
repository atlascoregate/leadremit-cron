<?php

namespace App\Http\Controllers\Api;

use App\Utilities\Helpers;
use App\Models\PaymentLink;
use App\Http\Controllers\Controller;
use App\Services\Checkout\CheckoutSwitch;
use App\Services\Checkout\CheckoutService;
use App\Http\Requests\Api\Checkout\CheckoutLinkRequest;
use App\Http\Requests\Api\Checkout\ProcessCheckoutRequest;
use App\Http\Requests\Api\Checkout\ProcessCardPaymentRequest;

class SingleChargeV2Controller extends Controller
{

    public function getPaymentLink(CheckoutLinkRequest $request)
    {
        $user = $this->getUser();
        $data = $request->all();
        $reference = (new Helpers())->transactionReference();
        $response = (new CheckoutService($user, $data, $reference))->createLink();
        return $this->successResponder($response);
    }

    public function paymentLink(CheckoutLinkRequest $request)
    {
        $user = $this->getUser();
        $data = $request->all();
        $reference = (new Helpers())->transactionReference();
        $response = (new CheckoutService($user, $data, $reference))->createLink();
        return $this->successResponder($response);
    }

    public function processCardPayment(ProcessCardPaymentRequest $request)
    {
        $user = $this->getUser();
        $data = $request->all();
        $reference = (new Helpers())->transactionReference();
        $payment_link = PaymentLink::where('reference', $data['payment_reference'])->first();
        $charge = $this->getCharge($user, $data['amount']);
        $response = (new CheckoutSwitch($user, $data, $reference, $charge, $payment_link))->checkout();
        return $this->successResponder($response, 200, 'Action Successful');
    }

    public function confirmOtp(ProcessCheckoutRequest $request)
    {
        $user = $this->getUser();
        $data = $request->all();
        $reference = (new Helpers())->transactionReference();
        $response = (new CheckoutSwitch($user, $data, $reference))->checkout();
        return $this->successResponder($response);
    }

    public function processCheckout(ProcessCheckoutRequest $request)
    {
        $user = $this->getUser();
        $data = $request->all();
        $reference = (new Helpers())->transactionReference();
        $charge = $this->getCharge($user, $data['amount']);
        $response = (new CheckoutSwitch($user, $data, $reference, $charge))->checkout();
        return $this->successResponder($response);
    }
}
