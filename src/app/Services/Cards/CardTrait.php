<?php

namespace App\Services\Cards;

use Exception;
use App\Models\User;
use App\Trait\WalletTrait;
use App\Trait\SystemTraits;
use App\Models\SingleCharge;
use App\Enum\TransactionType;
use App\Trait\PlatformChargeTrait;
use App\Trait\ProcessorChargeTrait;


trait CardTrait
{
    use SystemTraits, WalletTrait,
        PlatformChargeTrait, ProcessorChargeTrait;

    /**
     * Mask PAN
     * 
     * @param string $pan 
     * @return string 
     */
    public function maskPan(string $pan)
    {
        $pan = str_replace(' ', '', $pan);
        $firstSix = substr($pan, 0, 6);
        $lastFour = substr($pan, strlen($pan) - 4);
        return $firstSix . ' **** **** ' . $lastFour;
    }

    /**
     * Get Charges
     * 
     * @param mixed $cardData 
     * @param User $user 
     * @param mixed $processor 
     * @return array|bool 
     */
    public function _getCharge(mixed $cardData, User $user, mixed $processor): array|bool
    {
        /** Get cost settings */
        $platformCharge = $this->getPlatformCost(
            $user,
            TransactionType::PAYOUT,
            $cardData['amount'],
            TransactionType::CARD_WALLET_TRANSACTION,
            $processor
        );
        $processorCharge = $this->getProcessorCost(
            TransactionType::PAYOUT,
            TransactionType::CARD_WALLET_TRANSACTION,
            $cardData['amount'],
            $processor
        );

        if (!$platformCharge || !$processorCharge) return false;
        
        $customerReference = $cardData['reference'];
        $feeBearer = $this->getFeeBearer($customerReference);
        $actualProcessorCharge = $this->getActualProcessorDeductible($processorCharge, $cardData['amount']);
        $actualPlatformCharge = $this->getActualPlatformDeductible($platformCharge, $cardData['amount'], $feeBearer);
        return [
            'charge' => $actualPlatformCharge,
            'net_amount' => ($cardData['amount'] - $actualPlatformCharge),
            'revenue' => ($actualPlatformCharge - $actualProcessorCharge),
            'channel_charge' => $actualProcessorCharge,
            'platform_charge_id' => $platformCharge->id,
            'processor_charge_id' => $processorCharge->id,
        ];

    }

    /**
     * Get fee Bearer
     * 
     * @param mixed $customerReference 
     * @return mixed 
     */
    private function getFeeBearer($customerReference): mixed
    {
        if (empty(($customerReference))) return null;
        $feeBearer = SingleCharge::where('reference', $customerReference)->value('feeBearer');
        if (empty($feeBearer)) return null;
        return $feeBearer;
    }
}
