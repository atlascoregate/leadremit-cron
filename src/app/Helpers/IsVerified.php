<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait IsVerified
{
    private function isVerified($user)
    {
        if(empty($user->kyc_verified_at))
        {
            return false;
        }
        return true;
    }
}
