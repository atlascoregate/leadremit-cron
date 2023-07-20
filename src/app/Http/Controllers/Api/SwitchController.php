<?php

namespace App\Http\Controllers\Api;

use App\Enum\Chanel;
use App\Enum\Services;
use App\Exceptions\ApiException;
use App\Models\ChanelSwitch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SwitchRequest;

class SwitchController extends Controller
{

    private function serviceMapingCheck($service, $chanel)
    {
        $map = [
            Services::ACCOUNT => [
                Chanel::VFD,
                Chanel::FINCRA,
            ],
            Services::CHECKOUT => [
                Chanel::CORAL_PAY,
                Chanel::PAYSTACK,
                Chanel::MPGS,
            ],
            Services::PAYOUT =>[
                Chanel::VFD,
                Chanel::FINCRA,
            ]
        ];
        if(!in_array( $chanel,$map[$service])){
            throw new ApiException("The selected chanel '{$chanel}' is not implemented to provide this service '{$service}'");
        }
    }

    public function switchChanel(SwitchRequest $request)
    {
        $service = $request->service;
        $chanel = $request->chanel;

        $this->serviceMapingCheck($service, $chanel);
        $switch = ChanelSwitch::firstOrNew(['service' => $service]);
        $switch->chanel = $chanel;
        $switch->save();
        return response()->json($switch);
    }

    public function getSwitchChanel()
    {
        $switch = ChanelSwitch::all();
        return response()->json($switch);
    }
}
