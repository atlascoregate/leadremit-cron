<?php

namespace App\Enum;

class FeeBearer
{
    const MERCHANT = "merchant";
    const CUSTOMER = "customer";

    public static array $feeBearers = [
        self::MERCHANT, self::CUSTOMER
    ];
}
