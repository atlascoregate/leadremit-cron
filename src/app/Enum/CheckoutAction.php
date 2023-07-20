<?php

namespace App\Enum;

class CheckoutAction
{
    public const SUCCESSFUL = 'SUCCESSFUL';
    public const FAILED = 'FAILED';
    public const PIN_REQUIRED = 'PIN_REQUIRED';
    public const OTP_REQUIRED = 'OTP_REQUIRED';
    public const PHONE_NUMBER_REQUIRED = 'PHONE_NUMBER_REQUIRED';
    public const EXPIRED_CARD = 'EXPIRED_CARD';
}
