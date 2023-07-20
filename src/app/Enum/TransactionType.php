<?php

namespace App\Enum;

enum TransactionType: int
{
    const DEPOSIT = 'DEPOSIT';
    const PAYOUT = 'PAYOUT';
    const KYC = 'KYC';

    public static function types()
    {
        $types = [
            'DEPOSIT',
            'PAYOUT',
            'KYC',
        ];
        return $types;
    }
}
