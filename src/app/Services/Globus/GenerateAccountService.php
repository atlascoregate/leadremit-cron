<?php

namespace App\Services\Globus;

use App\Enum\Status;
use App\Enum\CompanyTypes;
use App\Enum\RequestChannel;
use App\Services\Globus\Enum;
use Illuminate\Support\Carbon;
use App\Models\UserAccountTrail;
use App\Jobs\NotifyUserAccountJob;
use App\Services\UserAccount\StoreService;

class GenerateAccountService extends Base
{

    const UNMARRIED = "UNMARRIED";
    const MARRIED = "MARRIED";
    const DIVORCED = "DIVORCED";
    const WIDOW = "WIDOW";
    const WIDOWER = "WIDOWER";
    const LEGALLY_SEPARATED = "LEGALLY SEPARATED";
    const LIVE_IN_RELATIONSHIP = "LIVE-IN RELATIONSHIP";
    const SYSTEM_DEFAULT_EXPIRES_AT = 30;
    const VIRTUAL_ACCOUNT_PERSONAL = "api/v2/virtual-account-lite";
    const VIRTUAL_ACCOUNT_CORPORATE = "api/v2/virtual-account-lite";
    const BANK_VERIFICATION_NUMBER_QUERY = "bvn/full?bvn=";
    const RC_NUMBER_QUERY = "cac/advance?rc=";
    const BUSINESS_NAME = "bn";
    const INCORPORATED_TRUSTESS = "it";
    const COMPANY = "co";


    /**
     * Generate account number
     * 
     * @param string $validityTpye
     * @return string
     */
    public function generateAccountNumber(string $validityTpye = Status::PERMANENT): string
    {
        if($validityTpye === Status::PERMANENT) $prefix = config('walletservice.globus_bank_parmanent_prefix');
        else $prefix = config('walletservice.globus_bank_onetime_prefix');

        $length = 7;
        $accountNumber = '';
        for ($i = 0; $i < $length; $i++) {
            $accountNumber .= mt_rand(0, 9);
        }
        return "{$prefix}{$accountNumber}";
    }
    
    /**
     * Construct payload
     * 
     * @param mixed $virtualAccountServicePayload
     * @param string $validated_account_name
     * @return array
     */
    private function constructPayload(mixed $virtualAccountServicePayload, string $validated_account_name): array
    {
        $constructPayload = [];
        $constructPayload["AccountName"] = $validated_account_name;
        $constructPayload["LinkedPartnerAccountNumber"] = config('walletservice.globus_linked_partner_account_number');
        $constructPayload["VirtualAccountNumber"] = $this->generateAccountNumber($virtualAccountServicePayload->validity_type);
        $constructPayload["DOB"] = ( $virtualAccountServicePayload->dob ) ? self::formatDobDate( $virtualAccountServicePayload->dob ) : self::formatDobDate( config('walletservice.globus_default_dob') );
        $constructPayload["City"] = ( $virtualAccountServicePayload->city ) ? $virtualAccountServicePayload->city : config('walletservice.globus_default_city');
        $constructPayload["State"] = ( $virtualAccountServicePayload->state ) ? $virtualAccountServicePayload->state : config('walletservice.globus_default_state');
        $constructPayload["Sex"] = ( $virtualAccountServicePayload->gender ) ? self::getAppropriateGender( $virtualAccountServicePayload->gender ) : self::getAppropriateGender( config('walletservice.globus_default_gender') );
        $constructPayload["Maritalstatus"] = ( $virtualAccountServicePayload->marital_status ) ? self::getAppropriateMaritalStatus( $virtualAccountServicePayload->marital_status ) : self::getAppropriateMaritalStatus( config('walletservice.globus_default_marital_status') );
        $constructPayload["CanExpire"] = ( $virtualAccountServicePayload->validity_type === Status::ONETIME ) ? true : false;
        if ( $virtualAccountServicePayload->validity_type === Status::ONETIME ) {
            $constructPayload["ExpiredTime"] = self::SYSTEM_DEFAULT_EXPIRES_AT;
            $constructPayload["TransactionAmount"] = $virtualAccountServicePayload->transaction_amount;
        }
        $constructPayload["PhoneNo"] = ( $virtualAccountServicePayload->phone_no ) ? $virtualAccountServicePayload->phone_no : config('walletservice.globus_default_mobile');
        $constructPayload["CustomerAddress"] = ( $virtualAccountServicePayload->address ) ?  $virtualAccountServicePayload->address : config('walletservice.globus_default_address');
        $constructPayload["IsCardable"] = false;
        $constructPayload["Email"] = ( $virtualAccountServicePayload->email ) ? $virtualAccountServicePayload->email : config('walletservice.globus_default_email');
        $constructPayload["hasTransactionAmount"] = ( $virtualAccountServicePayload->validity_type === Status::ONETIME && $virtualAccountServicePayload->transaction_amount > 0 ) ? true : false;

        return $constructPayload;

    }

    /**
     * Get appropriate marital status
     * 
     * @param string $maritalStatus
     * @return string
     */
    public static function getAppropriateMaritalStatus(string $maritalStatus ): string
    {
        return match ($maritalStatus) {
            self::UNMARRIED => MaritalStatus::UNMARRIED,
            self::MARRIED => MaritalStatus::MARRIED,
            self::DIVORCED => MaritalStatus::DIVORCED,
            self::WIDOW => MaritalStatus::WIDOW,
            self::WIDOWER => MaritalStatus::WIDOWER,
            self::LEGALLY_SEPARATED => MaritalStatus::LEGALLY_SEPARATED,
            self::LIVE_IN_RELATIONSHIP => MaritalStatus::LIVE_IN_RELATIONSHIP,
            default => "Unknown"
        };
    }

    /**
     * Format date of birth
     * to the default date
     * 
     * @param string $dateString
     * @return string
     */
    public static function formatDobDate(string $dateString): string
    {
        $carbonDate = Carbon::createFromFormat('Y-m-d', $dateString);
        $normalDateFormat = $carbonDate->format('d-m-Y');
        return $normalDateFormat;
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
                $names = [trim(strtoupper($response["entity"]["first_name"])), trim(strtoupper($response["entity"]["last_name"])), trim(strtoupper($response["entity"]["middle_name"]))];
                if(!in_array(trim(strtoupper($data->first_name)), $names) || !in_array(trim(strtoupper($data->last_name)), $names)) {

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
                $firstname_affiliates_data[] = trim(strtoupper($value["firstname"]));
                $othername_affiliates_data[] = trim(strtoupper($value["othername"]));
                $surname_affiliates_data[] = trim(strtoupper($value["surname"]));
            }
            $affiliates_names = array_merge($firstname_affiliates_data, $othername_affiliates_data, $surname_affiliates_data);
            if(!in_array(trim(strtoupper($data->first_name)), $affiliates_names) || !in_array(trim(strtoupper($data->last_name)), $affiliates_names)) {
                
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
        if ( $userAccountTrail->user_id = '366' || $userAccountTrail->user_id = 366) {
            if($payload->first_name === "ABDULKADIR" && $payload->last_name === "BABAWURO") {
                $validated_account_name = "FEDERAL COLLEGE OF EDUCATION POTISKUM";
            }
        }
        $path = ( $payload->account_type === Status::CORPORATE ) ? self::VIRTUAL_ACCOUNT_CORPORATE : self::VIRTUAL_ACCOUNT_PERSONAL;
        $response = ( config('app.env') !== "production" ) ? $this->mockResponse($payload, $validated_account_name) : $this->makeProtectedPost($path, $this->constructPayload($payload, $validated_account_name));
        if($response && isset($response['responsecode']) && $response['responsecode'] === Enum::SUCCESS_CODE) {

            $this->updateUserAccountTrail($userAccountTrail, $response, $validated_account_name, Status::SUCCESSFUL); /** Update user account trail */
            $this->createUserAccount($payload, $response, $validated_account_name); /** Create user account */

           /** Notify customer */
           $this->notification($payload, Status::SUCCESSFUL, $response["responsemessage"], $response["result"]["virtualaccount"], $validated_account_name);

        } else if ($response && isset($response['responsemessage'])) {
            $response["result"]["virtualaccount"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        } else {
            $response['responsemessage'] = "Could not process account number generation";
            $response["result"]["virtualaccount"] = null;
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
                    "account_number" => $response["result"]["virtualaccount"],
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
        $userAccountTrail->account_number = $response["result"]["virtualaccount"];
        $userAccountTrail->account_name = $validated_account_name;
        $userAccountTrail->provider_message = $response["responsemessage"];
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
    public function mockResponse(mixed $payload, string $validated_account_name): array
    {
        $response=[];
        $account_number = $this->constructPayload($payload, $validated_account_name);
        $response["responsecode"] = Enum::SUCCESS_CODE;
        $response["responsemessage"] = "Virtual account created successfully";
        $response["result"]["virtualaccount"] = $account_number["VirtualAccountNumber"];
        return $response;
    }


    /**
     * Virtual account creation versiion 2
     * 
     * @param mixed $payload 
     * @param mixed $userAccountTrail 
     * @param string $validated_account_name
     * @return void 
     */
    public function virtualAccountCreation_v2(mixed $payload): void
    {
        $userAccountTrail = $this->lookupData($payload);
        $path = ( $payload->account_type === Status::CORPORATE ) ? self::VIRTUAL_ACCOUNT_CORPORATE : self::VIRTUAL_ACCOUNT_PERSONAL;
        $response = ( config('app.env') !== "production" ) ? $this->mockResponse($payload, $userAccountTrail->account_name) : $this->makeProtectedPost($path, $this->constructPayload($payload, $userAccountTrail->account_name));
        if($response && isset($response['responsecode']) && $response['responsecode'] === Enum::SUCCESS_CODE) {

            $this->updateUserAccountTrail($userAccountTrail, $response, $userAccountTrail->account_name, Status::SUCCESSFUL); /** Update user account trail */
            $this->createUserAccount($payload, $response, $userAccountTrail->account_name); /** Create user account */

           /** Notify customer */
           $this->notification($payload, Status::SUCCESSFUL, $response["responsemessage"], $response["result"]["virtualaccount"], $userAccountTrail->account_name);

        } else if ($response && isset($response['responsemessage'])) {
            $response["result"]["virtualaccount"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        } else {
            $response['responsemessage'] = "Could not process account number generation";
            $response["result"]["virtualaccount"] = null;
            $this->updateUserAccountTrail($userAccountTrail, $response); /** Update user account trail */
        }
    }

    /**
     * Get look data
     * 
     * @param mixed $payload 
     * @return mixed 
     */
    private function lookupData(mixed $payload): mixed
    {
        $lookupData_ = UserAccountTrail::whereReference($payload->reference)
        ->whereValidityType(Status::PERMANENT)
        ->first();
        return $lookupData_;
    }
}
