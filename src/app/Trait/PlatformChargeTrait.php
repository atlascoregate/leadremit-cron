<?php

namespace App\Trait;

use App\Enum\ChargeType;
use App\Enum\FeeBearer;
use App\Enum\MerchantType;
use App\Enum\Status;
use App\Models\PlatformCharge;
use App\Models\User;

trait PlatformChargeTrait
{
    /**
     * @param User $user
     * @param string $transaction_type
     * @param string $amount
     * @param string $service_type
     * @param string $processor
     * @return mixed
     */
    public function getPlatformCost(
        User $user,
        string $transaction_type,
        string $amount,
        string $service_type,
        string $processor
    ): mixed
    {
        $specialCosting = PlatformCharge::whereHas(
            'users', function ($query) use ($user) {
            return $query->where('id', $user->id);
        }
        )->where('transaction_type', $transaction_type)
            ->where('processor', $processor)
            ->where('service_type', $service_type)
            ->where('is_base', false)
            ->where('status', Status::ACTIVE)
            ->where('minimum', '<=', $amount)
            ->where('maximum', '>=', $amount)
            ->where('customer_type', MerchantType::MERCHANT)
            ->first();

        if($specialCosting) {
            return $specialCosting;
        }

        return PlatformCharge::where("transaction_type", $transaction_type)
            ->where('is_base', true)
            ->where('processor', $processor)
            ->where('service_type', $service_type)
            ->where('status', Status::ACTIVE)
            ->where('minimum', '<=', $amount)
            ->where('maximum', '>=', $amount)
            ->where('customer_type', MerchantType::MERCHANT)
            ->first();
    }

    /**
     * @param $costSettings
     * @param $amount
     * @return float|int
     */
    public function getActualPlatformDeductible($costSettings, $amount, $feeBearer = null): float|int
    {
        if($costSettings) {
            if($costSettings->charge_type === ChargeType::FLAT) {
                return $costSettings->charge_value;
            }
            if($feeBearer == FeeBearer::CUSTOMER)
            {
                $actualChargePercentage = ($costSettings->charge_value / 100) + 1;
                $netAmount = $amount / $actualChargePercentage;
                $charge = $amount - $netAmount;
                return $charge;
            }
            return ($costSettings->charge_value / 100) * $amount;
        }
        return 0;
    }
}
