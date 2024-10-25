<?php

namespace App\Services\UserAccount;

use App\Enum\Status;
use App\Models\User;
use App\Utilities\Utility;
use App\Models\UserAccount;
use App\Models\UserAccountTrail;
use Illuminate\Support\Facades\Log;

class StoreService
{
    protected mixed $data;
    protected User|null $user;

    public function __construct(mixed $data = null, User $user = null)
    {
        $this->data = $data;
        $this->user = $user;
    }

    public function run(): mixed
    {
        return UserAccount::firstOrCreate(
            [
                "user_id"        => $this->user->id,
                "bvn"            => $this->data['bvn'],
                "account_number" => $this->data['account_number'],
                "provider"       => $this->data['provider'],
            ],
            [
                "user_id"            => $this->user->id,
                "bank"               => $this->data['bank'],
                "bvn"                => $this->data['bvn'],
                "account_name"       => $this->data['account_name'],
                "account_number"     => $this->data['account_number'],
                "account_reference"  => $this->data['account_reference'] ?? Utility::generateTransactionReference(),
                "provider"           => $this->data['provider'],
                "status"             => Status::ACTIVE,
                "amount"             => $this->data['amount'] ?? null,
                "validity_type"      => $this->data['validity_type'] ?? Status::PERMANENT,
                "expires_at"         => $this->data['expires_at'] ?? null,
                "account_type"       => $this->data['account_type'] ?? null,
                "is_parent"          => isset($this->data['is_parent']) && (bool)$this->data['is_parent'],
                "meta"               => isset($this->data['meta']) ? json_encode($this->data['meta']) : null,
                "subaccount_id"      => $this->data['subAccount'] ?? null,
                "customer_reference" => $this->data['customer_reference'] ?? null
            ]
        );
    }

    /**
     * Log trail
     * 
     * @param mixed $data 
     * @return mixed 
     */
    public function logTrail(mixed $data): mixed
    {
        return UserAccountTrail::create(
            [
                "user_id" => $data["user_id"],
                "bvn" => $data["bvn"],
                "nin" => $data["nin"],
                "type" => $data["type"],
                "reference" => $data["reference"],
                "validity_type" => $data["validity_type"],
                "channel" => $data["channel"],
                "meta" => $data["meta"],
                "new_status" => Status::PROCESSING,
                "personal_provider_response" => null,
                "corporate_provider_response" => null
            ]
        );
    }
}
