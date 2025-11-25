<?php

namespace App\Services;

use App\Enum\Channel;
use App\Enum\Services;
use App\Models\ChannelSwitch;
use App\Exceptions\ApiException;
use App\Services\VFD\VFDAccount;
use App\Services\VFD\VFDTransfer;
use App\Services\Fincra\FincraAccount;
use App\Services\Fincra\FincraWebhook;
use App\Services\Fincra\FincraTransfer;
use App\Services\VFD\VFDTransferProcessor;
use App\Services\Fincra\FincraTransferProcessor;
use App\Services\PayoutService\PayoutAccount;
use App\Services\PayoutService\PayoutTransfer;
use App\Services\PayoutService\PayoutTransferProcessor;
use App\Services\PayoutService\PayoutWebhook;

class SwitchService
{

    private function getService($service)
    {
        $service = ChannelSwitch::where('service', $service)->first();
        return $service ? $service->chanel : Channel::PAYOUT_SERVICE;
    }

    public  static function handleWebhook($service, $data)
    {
        switch ($service) {
            case (Channel::FINCRA);
                return (new FincraWebhook($data))->run();
            case (Channel::PAYOUT_SERVICE);
                return (new PayoutWebhook($data))->run();
            default;
                throw new ApiException('Invalid Channel or channel not structured to handle this request');
        }
    }

    public  static function processQueueDisbursement($transaction, $data)
    {
        return (new PayoutTransferProcessor($transaction, $data))->processQueue();
    }

    public  static function requery($transaction)
    {
        return (new PayoutTransferProcessor($transaction))->requery();
    }

    public  static function queueDisbursement($user, $data, $reference, $charge)
    {
        return (new PayoutTransfer($user, $data, $reference, $charge))->queue();
    }

    public  static function disburse($user, $data, $reference, $charge)
    {
        return (new PayoutTransfer($user, $data, $reference, $charge))->run();
    }

    public  static function lookup($data)
    {
        return (new PayoutAccount($data))->lookup();
    }

    public static function getBankList()
    {
        return (new PayoutAccount())->getBankList();
    }
}
