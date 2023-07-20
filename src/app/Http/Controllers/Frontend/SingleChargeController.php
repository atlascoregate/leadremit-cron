<?php

namespace App\Http\Controllers\Frontend;

use App\Models\User;
use Hamcrest\Core\Set;
use App\Models\Gateway;
use App\Helpers\HasPayment;
use App\Models\SingleCharge;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Services\Collection\CollectionServices;
use Exception;

class SingleChargeController extends Controller
{
    use HasPayment;

    public function index(SingleCharge $singleCharge)
    {
         if (!$singleCharge || $singleCharge->status < 1) {
            abort(404);
            // return redirect()->route('user.single-charges.index')->with('error', 'Payment Link expired!');
        } else {
            $this->clearSessions();
            $singleCharge->load('user.currency', 'currency');
            $user = User::find($singleCharge->user_id);
            $banks = (new CollectionServices($user))->ussdBankList();
            return view('frontend.singleCharge.direct', compact('singleCharge', 'banks'));
        }
    }

    public function processPayment(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->processPayment();
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }

    public function completePayment(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->completePayment();
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }


    public function generateBankCode(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->generateBankCode();
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }


    public function generateAccountNo(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->generateAccountNo();
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }

    public function confirmAccountPayment(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->confirmAccountPayment();
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }

    public function confirmUssd(Request $request, SingleCharge $singleCharge)
    {
        try {
            $user = User::find($singleCharge->user_id);
            $data = $request->all();
            $response = (new CollectionServices($user, $data, $singleCharge))->confirmUssd();
            $response->data->{'redirect_url'} = $singleCharge->redirect_url;
            return $response;
        } catch (Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());
        }
    }


    public function gateway(Request $request, SingleCharge $singleCharge)
    {
        $request->validate([
            'gateway' => ['required', 'exists:gateways,id'],
            'amount' => [Rule::requiredIf(fn () => !$singleCharge->amount), 'numeric']
        ]);
        $this->clearSessions();
        $amount = $singleCharge->amount > 0 ? $singleCharge->amount : $request->input('amount');
        Session::put('amount', $amount);

        $gateway = Gateway::findOrFail($request->input('gateway'));

        return view('frontend.singleCharge.gateway', compact('singleCharge', 'gateway', 'amount'));
    }

    public function payment(Request $request, SingleCharge $singleCharge, Gateway $gateway)
    {
        $this->validateRequest($request, $gateway);

        //Store Data For Save to DB
        Session::put('singlePaymentData', [
            'singleCharge' => $singleCharge,
            'gateway' => $gateway
        ]);

        if (Auth::check()) {
            $info = [
                'name' => Auth::user()->name,
                'email' => Auth::user()->email
            ];
        } else {
            $info = [
                'name' => $request->input('name'),
                'email' => $request->input('email')
            ];
        }

        $amount = Session::get('amount');

        $convertedAmount = convert_money_direct($amount, $singleCharge->currency, $gateway->currency);
        $data = [
            'currency' => $gateway->currency->code,
            'name' => $info['name'],
            'email' => $info['email'],
            'phone' => $request->input('phone'),
            'billName' => 'Single Charge',
            'amount' => $convertedAmount,
            'test_mode' => $gateway->test_mode,
            'charge' => $gateway->charge,
            'pay_amount' => round($convertedAmount + $gateway->charge, 2),
            'gateway_id' => $gateway->id,
            'payment_type' => 'single_charge',
            'request_from' => 'merchant'
        ];
        Session::put('userInfo', $info);
        Session::put('without_tax', true);
        Session::put('payment_type', 'payment_type');
        Session::put('fund_callback.success_url', '/payment/success');
        Session::put('fund_callback.cancel_url', '/payment/failed');
        if (!Auth::check()) {
            Session::put('without_auth', true);
        } else {
            Session::put('without_auth', false);
        }

        return $this->proceedToPayment($request, $gateway, $data);
    }
}
