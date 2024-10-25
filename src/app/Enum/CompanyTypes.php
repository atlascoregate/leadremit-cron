<?php

namespace App\Enum;

class CompanyTypes
{
    const BUSINESS_NAME = 'BUSINESS_NAME';
    const COMPANY = "COMPANY";
    const INCORPORATED_TRUSTESS = 'INCORPORATED_TRUSTESS';
    const LIMITED_PARTNERSHIP = 'LIMITED_PARTNERSHIP';
    const LIMITED_LIABILITY_PARTNERSHIP = 'LIMITED_LIABILITY_PARTNERSHIP';

    public static array $all = [
        self::BUSINESS_NAME,
        self::COMPANY,
        self::INCORPORATED_TRUSTESS,
        self::LIMITED_PARTNERSHIP,
        self::LIMITED_LIABILITY_PARTNERSHIP,
    ];
}
