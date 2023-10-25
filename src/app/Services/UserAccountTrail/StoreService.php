<?php

namespace App\Services\UserAccountTrail;

use App\Models\User;
use App\Models\UserAccount;
use App\Models\UserAccountTrail;

class StoreService
{
    protected UserAccount $account;
    protected User $user;
    protected string $status;

    public function __construct(UserAccount $account, User $user, string $status)
    {
        $this->account = $account;
        $this->user = $user;
        $this->status = $status;
    }

    public function run()
    {
        return UserAccountTrail::create(
            [
                "user_id" => $this->user->id,
                "account_number" => $this->account->account_number,
                "account_name" => $this->account->account_name,
                "new_status" => $this->status
            ]
        );
    }
}
