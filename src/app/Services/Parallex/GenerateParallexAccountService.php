<?php

namespace App\Services\Parallex;

use App\Enum\Status;
use App\Enum\CompanyTypes;
use App\Utilities\Utility;
use App\Enum\RequestChannel;
use App\Jobs\NotifyUserAccountJob;
use App\Services\UserAccount\StoreService;

class GenerateParallexAccountService extends Base
{
    const SYSTEM_DEFAULT_EXPIRES_AT = 30;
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
    private function constructPayload(mixed $virtualAccountServicePayload): array
    {
        $constructPayload = [
            "middleName" => "",
            "firstName" => $virtualAccountServicePayload->first_name,
            "lastName" => $virtualAccountServicePayload->last_name
        ];

        return $constructPayload;
    }

    /**
     * Get appropriate title
     * 
     * @param string $gender 
     * @return string 
     */
    public function getTitle( string $gender ): string
    {
        $titleString = ( $gender === "MALE") ? "Mr" : "Mrs";
        return $titleString;
    }

    /**
     * Get appropriate gender
     * 
     * @param string $gender 
     * @return string 
     */
    public function getAppropriateGender( string $gender ): string
    {
        $genderString = ( $gender === "MALE") ? "M" : "F";
        return $genderString;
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
        $response = $this->makeProtectedPost("/GeneratePermanentAccountNumber", $this->constructPayload($payload));

        if($response && isset($response['responseCode']) && $response["responseCode"] === self::PROVIDER_RESPONSE_CODE && isset($response["data"]["accountNumber"]) ) {

            $this->updateUserAccountTrail($userAccountTrail, $response, $validated_account_name, Status::SUCCESSFUL); /** Update user account trail */
            $this->createUserAccount($payload, $response, $validated_account_name); /** Create user account */

           /** Notify customer */
           $this->notification($payload, Status::SUCCESSFUL, $response["responseDescription"], $response["data"]["accountNumber"], $validated_account_name);

        } else if ($response && isset($response['responseDescription'])) {
            $response["data"]["accountNumber"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        } else {
            $response['message'] = "Could not process account number generation";
            $response["data"]["accountNumber"] = null;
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
                    "account_number" => $response["data"]["accountNumber"],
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
        $userAccountTrail->account_number = $response["data"]["accountNumber"];
        $userAccountTrail->account_name = $validated_account_name;
        $userAccountTrail->provider_message = $response["responseDescription"];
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
        $response["responseCode"] = self::PROVIDER_RESPONSE_CODE;
        $response["message"] = "Account Number Generated Successfully";
        $response["data"]["accountNumber"] = "6035698390";
        $response["data"]["accountName"] = "Luke John";
        return $response;
    }
}