<?php

namespace App\Services\Hillpost;

use App\Enum\Status;
use App\Enum\CompanyTypes;
use App\Utilities\Utility;
use App\Enum\RequestChannel;
use App\Jobs\NotifyUserAccountJob;
use Illuminate\Support\Facades\Log;
use App\Services\UserAccount\StoreService;

class GenerateHillpostAccountService extends Base
{
    const BANK_VERIFICATION_NUMBER_QUERY = "bvn/full?bvn=";
    const RC_NUMBER_QUERY = "cac/advance?rc=";
    const BUSINESS_NAME = "bn";
    const INCORPORATED_TRUSTESS = "it";
    const COMPANY = "co";
    
    /**
     * Construct payload
     * 
     * @param mixed $virtualAccountServicePayload
     * @param string $validated_account_name
     * @return array
     */
    private function constructPayload(mixed $virtualAccountServicePayload, string $validated_account_name): array
    {
        $data = "HILLPOST".$virtualAccountServicePayload->bvn.$validated_account_name.$this->apiKey;
        $hash = hash('sha512', $data);
        $constructPayload = [
            "AccountName" => $validated_account_name,
            "BVN" => $virtualAccountServicePayload->bvn,
            "HashData" => $hash,
            "MerchantCode" => "HILLPOST"
        ];
        return $constructPayload;
    }

    /**
     * Initiate virtual account
     * 
     * @param mixed $data 
     * @return void 
     */
    public function initiateVirtualAccount(mixed $data): void
    {
        $userAccountTrail = $this->userAccountTrail($data);
        if($data->account_type === Status::PERSONAL) {
            /** Validate BVN */
            $bvnResponse = $this->validateBvn($data, $userAccountTrail);
            if ($bvnResponse["status"] === true) {
                $this->virtualAccountCreation($data, $userAccountTrail, $bvnResponse["valid_account_name"]);
            } else {
                /** Notify customer for invalid identity submission */
                $this->notification($data, Status::FAILED, $userAccountTrail->personal_provider_response);
            }
        }

        if($data->account_type === Status::CORPORATE) {
            /** Validate BVN and RC NUMBER */
            $bvnResponse = $this->validateBvn($data, $userAccountTrail);
            if ($bvnResponse["status"] === true) {
                $rcResponse = $this->validate_RC_NO($data, $userAccountTrail);
                if($rcResponse["status"] === true) {
                    $this->virtualAccountCreation($data, $userAccountTrail, $rcResponse["valid_account_name"]);
                } else {
                    /** Notify customer for invalid identity submission */
                    $this->notification($data, Status::FAILED, $userAccountTrail->corporate_provider_response);
                }
            } else {
                /** Notify customer for invalid identity submission */
                $this->notification($data, Status::FAILED, $userAccountTrail->personal_provider_response);
            }
        }
    }

    /**
     * Validate BVN
     * 
     * @param mixed $data 
     * @param mixed $userAccountTrail 
     * @return array
     */
    public function validateBvn(mixed $data, mixed $userAccountTrail): array
    {
        if(config('app.env') === "local" || config('app.env') === "staging") $validateBvn = $this->dojahTestBvn;
        else $validateBvn = $data->bvn;

        $response = $this->makeProtectedDojahApiGet($validateBvn, self::BANK_VERIFICATION_NUMBER_QUERY);
        if(isset($response["entity"])) {

            if(config('app.env') === "local" || config('app.env') === "staging") {
                $userAccountTrail->personal_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $userAccountTrail->save();
                return ["status" => true, "valid_account_name" => $data->business_name];
            }
            
            if($response["entity"]["first_name"] || $response["entity"]["last_name"] || $response["entity"]["middle_name"]) {
                $names = [strtoupper($response["entity"]["first_name"]), strtoupper($response["entity"]["last_name"]), strtoupper($response["entity"]["middle_name"])];
                if(!in_array(strtoupper($data->first_name), $names) || !in_array(strtoupper($data->last_name), $names)) {

                    $userAccountTrail->personal_provider_response = Status::ERROR_IDENTITY_RESPONSE;
                    $userAccountTrail->save();
                    return ["status" => false];
                } else {

                    $userAccountTrail->personal_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                    $userAccountTrail->save();
                    return ["status" => true, "valid_account_name" => $response["entity"]["first_name"]." ".$response["entity"]["last_name"]];
                }
            }
        } else {
            $userAccountTrail->personal_provider_response = $response["error"];
            $userAccountTrail->save();
            return ["status" => false];
        }

        return ["status" => false];
    }

    /**
     * Validate RC NO
     * 
     * @param mixed $data 
     * @param mixed $userAccountTrail 
     * @return array
     */
    public function validate_RC_NO(mixed $data, mixed $userAccountTrail): array
    {
        $corporate_account_query_type = self::getAppropriateCorporateAccountType($data->corporate_account_type);
        $path = self::RC_NUMBER_QUERY.$data->rc_number."&class=premium&type=".$corporate_account_query_type;
        $response = $this->makeProtectedDojahCAC($path);
        if(isset($response["entity"])) {

            if(config('app.env') === "local" || config('app.env') === "staging") {
                $userAccountTrail->corporate_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $userAccountTrail->save();
                return ["status" => true, "valid_account_name" => $data->business_name];
            }
            
            $firstname_affiliates_data = $othername_affiliates_data = $surname_affiliates_data = [];
            foreach($response["entity"]["affiliates"] as $value){
                $firstname_affiliates_data[] = strtoupper($value["firstname"]);
                $othername_affiliates_data[] = strtoupper($value["othername"]);
                $surname_affiliates_data[] = strtoupper($value["surname"]);
            }
            $affiliates_names = array_merge($firstname_affiliates_data, $othername_affiliates_data, $surname_affiliates_data);
            if(!in_array(strtoupper($data->first_name), $affiliates_names) || !in_array(strtoupper($data->last_name), $affiliates_names)) {
                
                $userAccountTrail->corporate_provider_response = Status::ERROR_IDENTITY_RESPONSE;
                $userAccountTrail->save();
                return ["status" => false];
            } else {

                $userAccountTrail->corporate_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $userAccountTrail->save();
                return ["status" => true, "valid_account_name" => $response["entity"]["Name_of_Company"]];
            }
        } else {
            $userAccountTrail->corporate_provider_response = $response["error"];
            $userAccountTrail->save();
            return ["status" => false];
        }
    }

    /**
     * Get appropriate corporate account type
     * 
     * @param string $corporate_account_type
     * @return string
     */
    public static function getAppropriateCorporateAccountType(string $corporate_account_type): string
    {
        return match ($corporate_account_type) {
            CompanyTypes::BUSINESS_NAME => self::BUSINESS_NAME,
            CompanyTypes::INCORPORATED_TRUSTESS => self::INCORPORATED_TRUSTESS,
            default => self::COMPANY
        };
    }

    /**
     * User account trail
     * 
     * @param mixed $log 
     * @return mixed 
     */
    public function userAccountTrail(mixed $log): mixed
    {
        $trail = (
            new StoreService()
        )->logTrail(
            [
                "user_id" => $log->user->id,
                "bvn" => $log->bvn,
                "nin" => $log->nin,
                "type" => $log->account_type,
                "reference" => $log->reference,
                "validity_type" => $log->validity_type,
                "channel" => $log->channel,
                "meta" => json_encode($log)
            ]
        );

        return $trail;
    }

    /**
     * Virtual account creation
     * 
     * @param mixed $payload 
     * @param mixed $userAccountTrail 
     * @param string $validated_account_name
     * @return void 
     */
    public function virtualAccountCreation(mixed $payload, mixed $userAccountTrail, string $validated_account_name): void
    {
        // $response = ( config('app.env') !== "production" ) ? $this->mockResponse() : $this->makeProtectedPost($this->constructPayload($payload, $validated_account_name));
        $response = $this->makeProtectedPost($this->constructPayload($payload, $validated_account_name));
        if($response && isset($response['status']) && strtolower($response['status']) === strtolower(Status::SUCCESSFUL) && $response["data"]["provider_response_code"] === self::PROVIDER_RESPONSE_CODE) {

            $this->updateUserAccountTrail($userAccountTrail, $response, $validated_account_name, Status::SUCCESSFUL); /** Update user account trail */
            $this->createUserAccount($payload, $response, $validated_account_name); /** Create user account */

           /** Notify customer */
           $this->notification($payload, Status::SUCCESSFUL, $response["message"], $response["data"]["provider_response"]["account_number"], $validated_account_name);

        } else if ($response && isset($response['message'])) {
            $response["data"]["provider_response"]["account_number"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        } else {
            $response['message'] = "Could not process account number generation";
            $response["data"]["provider_response"]["account_number"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        }
    }

    /**
     * Create the user account
     * 
     * @param mixed $payload 
     * @param mixed $response 
     * @param string $validated_account_name
     * @return void
     */
    public function createUserAccount(mixed $payload, mixed $response, string $validated_account_name): void
    {
        (
            new StoreService(
                [
                    "user_id" => $payload->user->id,
                    "account_name" => $validated_account_name,
                    "account_number" => $response["data"]["provider_response"]["account_number"],
                    "bank" => $payload->channel,
                    "bvn" => $payload->bvn,
                    "provider" => $payload->channel,
                    "account_reference" => $payload->reference,
                    "status" => Status::ACTIVE,
                    "account_type" => $payload->account_type,
                    "is_parent" => $payload->is_parent,
                    "customer_reference" => $payload->customer_reference,
                    "meta" => $payload,
                    "request_channel" => RequestChannel::API
                ]
            )
        )->run();
    }
    
    /**
     * Update user account trail
     * 
     * @param mixed $userAccountTrail 
     * @param mixed $response
     * @param string|null $validated_account_name
     * @param string|Status $status 
     * @return void 
     */
    public function updateUserAccountTrail(mixed $userAccountTrail, mixed $response, string $validated_account_name = null, string $status = Status::PROCESSING): void
    {
        $userAccountTrail->account_number = $response["data"]["provider_response"]["account_number"];
        $userAccountTrail->account_name = $validated_account_name;
        $userAccountTrail->provider_message = $response["message"];
        $userAccountTrail->new_status = $status;
        $userAccountTrail->save();
    }

    /**
     * Notification
     * 
     * @param mixed $payload 
     * @param string $status 
     * @param mixed|null $generated_virtual_account 
     * @param string|null $validated_account_name 
     * @return void 
     */
    public function notification(mixed $payload, string $status, string $response_message, mixed $generated_virtual_account = null, string $validated_account_name = null): void
    {
        NotifyUserAccountJob::dispatch($payload, $status, $response_message, $generated_virtual_account, $validated_account_name)
            ->onConnection('webhook')
            ->onQueue('webhook'); /** Notify user account job */
    }

    /**
     * Mock response
     * 
     * @param mixed $payload 
     * @param string $validated_account_name 
     * @return array
     */
    public function mockResponse(): array
    {
        $response=[];
        $response["status"] = Status::SUCCESSFUL;
        $response["message"] = "Virtual account created successfully";
        $response["data"]["provider_response_code"] = self::PROVIDER_RESPONSE_CODE;
        $response["data"]["provider_response"]["account_number"] = Utility::generateRandomNumbers(10);
        $response["data"]["provider_response"]["account_reference"] = uniqid().Utility::generateRandomNumbers(5).time();
        return $response;
    }
}
