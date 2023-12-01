<?php

namespace App\Services\UserDormantAccount;

use App\Models\User;
use App\Models\UserAccount;
use App\Models\UserAccountTrail;
use App\Models\UserDormantAccount;

class StoreDormantAccountService
{
    protected UserAccount $account;
    protected User $user;

    public function __construct(UserAccount $account, User $user)
    {
        $this->account = $account;
        $this->user = $user;
    }

    public function run()
    {
        return UserDormantAccount::create(
            [
                "user_id" => $this->user->id,
                "account_number" => $this->account->account_number,
                "account_name" => $this->account->account_name,
                "account_reference" => $this->account->account_reference,
                "customer_reference" => $this->account->customer_reference,
                "provider" => $this->account->provider,
            ]
        );
    }
}
