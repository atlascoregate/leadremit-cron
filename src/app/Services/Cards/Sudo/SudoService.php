<?php

namespace App\Services\Cards\Sudo;

use Exception;
use App\Enum\Status;
use App\Enum\Channel;
use App\Trait\WalletTrait;
use App\Models\PlasticManagement;
use App\Services\Cards\CardTrait;
use App\Services\Cards\StoreService;
use App\Jobs\NotifyCustomerCardCreationJob;
use App\Services\Cards\CardResponseMessage;

class SudoService extends Base
{
    use WalletTrait, CardTrait;

    /**
     * 
     * @return void 
     */
    public function run()
    {
        $flat_card_data = $this->_storeCustomer($this->data);
        /** Validate BVN */
        $bvnResponse = $this->validateBvn($flat_card_data);
        if ($bvnResponse["status"] === false) {
            /** Notify customer for invalid identity submission */
            $this->failedNotification($flat_card_data, $flat_card_data->bvn_provider_response);
        }
        /** Validate NIN */
        $ninResponse = $this->validateNin($flat_card_data);
        if ($ninResponse["status"] === false) {
            /** Notify customer for invalid identity submission */
            $this->failedNotification($flat_card_data, $flat_card_data->nin_provider_response);
        }
        
        $match_success = false;
        $matchResults = $this->calculateNameMatchPercentage($bvnResponse["valid_names"], $ninResponse["valid_names"]);
        foreach ($matchResults as $match) {
            if($match['similarity'] >= self::NAMES_THRESHOLD) $match_success = true;
        }
        if($match_success === false) {
            $this->failedNotification($flat_card_data, CardResponseMessage::NAMES_DO_NOT_MATCH);
        } else {
            $this->_initiateCustomerCreation($flat_card_data, $bvnResponse["valid_names"], $ninResponse["meta"]);
        }
    }


    /**
     * Initiate Wallet
     * 
     * @return void
     */
    public function initiateWallet(): void
    {
        if($this->response['statusCode'] === self::SUCCESS_STATUS_CODE && $this->response['responseCode'] === self::RESPONSE_CODE) {
            $updatedTransaction = $this->updateTransaction($this->transaction, Status::SUCCESSFUL);
            $this->debitLocked($updatedTransaction, $this->user); /** Debit locked balance */
        } else {
            $updatedTransaction = $this->updateTransaction($this->transaction, Status::FAILED);
            $this->reverseDebit($updatedTransaction, $this->user); /** Reverse debit */
        }
    }

    /**
     * Update status
     * 
     * @param mixed $transaction 
     * @param mixed $status 
     * @return mixed 
     */
    public function updateTransaction($transaction, $status): mixed
    {
        $transaction->status = $status;
        $transaction->provider_status = $status;
        $transaction->save();
        return $transaction;
    }

    /**
     * Store Customer
     * 
     * @return mixed 
     */
    public function _storeCustomer(): mixed
    {
        $store_customer_card_info = (
            new StoreService(
                [
                    "user_id" => $this->data->user_id,
                    "bvn" => $this->data->bvn,
                    "nin" => $this->data->nin,
                    "account_type" => $this->data->account_type,
                    "customer_reference" => $this->data->customer_reference,
                    "provider" => Channel::SUDO
                ]
            )
        )->run();

        return $store_customer_card_info;
    }

    /**
     * Validate BVN
     * 
     * @param PlasticManagement $flat_card_data 
     * @return array
     */
    public function validateBVN(PlasticManagement $flat_card_data): array
    {
        if(config('app.env') === "local" || config('app.env') === "staging") $validateBvn = $this->dojahTestBvn;
        else $validateBvn = $flat_card_data->bvn;

        $response = $this->makeProtectedDojahApiGet($validateBvn, self::BANK_VERIFICATION_NUMBER_QUERY);
        if(isset($response["entity"])) {

            if(config('app.env') === "local" || config('app.env') === "staging") {
                $flat_card_data->bvn_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $flat_card_data->save();
                $names = [strtoupper("John"), strtoupper("Doe"), strtoupper("Frankfurt")];
                $meta["entity"]["residence_address_line_1"] = "4 Barnawa Close"; 
                $meta["entity"]["residence_state"] = "Lagos"; 
                return ["status" => true, "valid_names" => $names, "meta" => $meta["entity"]];
            }
            if($response["entity"]["first_name"] || $response["entity"]["last_name"] || $response["entity"]["middle_name"]) {
                $names = [strtoupper($response["entity"]["first_name"]), strtoupper($response["entity"]["last_name"]), strtoupper($response["entity"]["middle_name"])];
                $flat_card_data->bvn_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $flat_card_data->save();
                return ["status" => true, "valid_names" => $names];
            } else {
                return ["status" => false, Status::ERROR_IDENTITY_RESPONSE];
            }
        } else {
            $flat_card_data->bvn_provider_response = $response["error"];
            $flat_card_data->save();
            return ["status" => false];
        }
    }

    /**
     * Validate NIN
     * 
     * @param PlasticManagement $slim_case_data 
     * @return array
     */
    public function validateNIN(PlasticManagement $flat_card_data): array
    {
        if(config('app.env') === "local" || config('app.env') === "staging") $validateNin = $this->dojahTestNin;
        else $validateNin = $flat_card_data->nin;

        $response = $this->makeProtectedDojahApiGet($validateNin, self::NATIONAL_IDENTIFICATION_NUMBER_QUERY);
        if(isset($response["entity"])) {

            if(config('app.env') === "local" || config('app.env') === "staging") {
                $flat_card_data->nin_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $flat_card_data->save();
                $names = [strtoupper("John"), strtoupper("Doe"), strtoupper("Frankfurt")];
                $meta["entity"]["residence_address_line_1"] = "4 Barnawa Close"; 
                $meta["entity"]["residence_state"] = "Lagos"; 
                return ["status" => true, "valid_names" => $names, "meta" => $meta["entity"]];
            }
            if($response["entity"]["first_name"] || $response["entity"]["last_name"] || $response["entity"]["middle_name"]) {
                $names = [strtoupper($response["entity"]["first_name"]), strtoupper($response["entity"]["last_name"]), strtoupper($response["entity"]["middle_name"])];
                $flat_card_data->nin_provider_response = Status::SUCCESS_IDENTITY_RESPONSE;
                $flat_card_data->save();
                return ["status" => true, "valid_names" => $names, "meta" => $response["entity"]];
            } else {
                return ["status" => false, Status::ERROR_IDENTITY_RESPONSE];
            }
        } else {
            $flat_card_data->nin_provider_response = $response["error"];
            $flat_card_data->save();
            return ["status" => false];
        }
    }

    /**
     * Failed Notification
     * 
     * @param mixed $flat_card_data 
     * @param string $message
     * @return void 
     */
    public function failedNotification(mixed $flat_card_data, string $message): void
    {
        NotifyCustomerCardCreationJob::dispatch($flat_card_data, Status::FAILED, $message)
            ->onConnection('webhook')
            ->onQueue('webhook'); /** Notify customer creation job */
    }

    /**
     * Calculate Name Match Percentage
     * 
     * @param mixed $bvnNames 
     * @param mixed $ninNames 
     * @return array 
     */
    private function calculateNameMatchPercentage($bvnNames, $ninNames) {
        $resultsPercentage = [];
        foreach ($bvnNames as $name1) {
            foreach ($ninNames as $name2) {
                $similarity = 0;
                similar_text(trim($name1), trim($name2), $similarity);
                $resultsPercentage[] = [
                    'name1' => $name1,
                    'name2' => $name2,
                    'similarity' => $similarity
                ];
            }
        }
        /** Sort results by similarity percentage in descending order */
        usort($resultsPercentage, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return $resultsPercentage;
    }

    /**
     * Initiate Customer Creation
     * 
     * @param mixed $flat_card_data
     * @param mixed $bvnResponse 
     * @param mixed $bvnMeta 
     * @return void 
     */
    private function _initiateCustomerCreation(mixed $flat_card_data, mixed $bvnResponse, mixed $bvnMeta): void
    {
        $payload = [
            "type" => strtolower($flat_card_data->account_type),
            "name" => ucfirst(strtolower($bvnResponse[0]))." ".ucfirst(strtolower($bvnResponse[1])),
            "status" => "active",
            "individual" => [
                "firstName" => $bvnResponse[0],
                "lastName" => $bvnResponse[1]
            ],
            "billingAddress" => [
                "line1" => $bvnMeta["residence_address_line_1"],
                "line2" => $bvnMeta["residence_address_line_1"],
                "city" => $bvnMeta["residence_state"],
                "state" =>  $bvnMeta["residence_state"],
                "country" => "NG",
                "postalCode" => "100001"
            ]
        ];

        $response = $this->makeProtectedPost(self::CREATE_CUSTOMER_PATH, $payload);
        if(isset($response["data"]) && $response["statusCode"] === self::SUCCESS_STATUS_CODE) {
            /** Update database */
            $updated_flat_card_data = $this->updateCustomer($flat_card_data, $payload, $response);
            /** Notify customer for invalid identity submission */
            $this->successNotification($updated_flat_card_data, $response);
        }
        return;
    }

    /**
     * Update Customer Status
     * 
     * @param mixed $flat_card_data 
     * @param mixed $payload 
     * @param mixed $response
     * @return mixed 
     */
    private function updateCustomer(mixed $flat_card_data, mixed $payload, mixed $response): mixed
    {
        $flat_card_data->status = Status::ACTIVE;
        $flat_card_data->reference = $response["data"]["_id"];
        $flat_card_data->meta = json_encode($payload);
        $flat_card_data->save();
        return $flat_card_data;
    }

    /**
     * Success Notification
     * 
     * @param mixed $flat_card_data
     * @param mixed $response
     * @return void 
     */
    public function successNotification(mixed $flat_card_data, mixed $response): void
    {
        NotifyCustomerCardCreationJob::dispatch($flat_card_data, Status::SUCCESSFUL, CardResponseMessage::CARD_PROCESSED_SUCCESSFULLY, $response)
            ->onConnection('webhook')
            ->onQueue('webhook'); /** Notify customer creation job */
    }
}
