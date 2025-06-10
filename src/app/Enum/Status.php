<?php

namespace App\Enum;

class Status
{
    const ACTIVE = 'Active';
    const PROCESSING = "Processing";
    const PENDING = 'Pending';
    const SUCCESSFUL = "Successful";
    const PERSONAL = "Personal";
    const CORPORATE = "Corporate";
    const WEMA = "Wema";
    const MOZFIN = "Mozfin";
    const GLOBUS = "Globus";
    const FIDELITY = "Fidelity";
    const PARALLEX = "Parallex";
    const HILLPOST = "Hillpost";
    const SUDO = "Sudo";
    const VFD = "Vfd";
    const GTB = "Gtb";
    const MAIN = "Main";
    const SUB = "Sub";
    const NGN = "NGN";
    const DORMANT = "Dormant";
    const INCOMPLETE = "Incomplete";
    const APPROVED = "Approved";
    const FAILED = "Failed";
    const SUCCESS_IDENTITY_RESPONSE = "Valid Identity";
    const ERROR_IDENTITY_RESPONSE = "Invalid Identity";

    const ACTIVE_INT = "1";

    const ONETIME = "Onetime";
    const PERMANENT = "Permanent";

    const PENDING_ACTIVATION = 'Pending Activation';
    const REJECTED = 'Rejected';

    public static array $accountType = [
        self::PERSONAL, self::CORPORATE
    ];

    public static array $channel = [
        self::VFD, self::WEMA, self::GLOBUS, self::FIDELITY, self::HILLPOST
    ];

    public static array $businessType = [
        self::MAIN, self::SUB
    ];

    public static array $currencies = [
        self::NGN
    ];
}
