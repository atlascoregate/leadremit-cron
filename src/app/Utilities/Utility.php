<?php

namespace App\Utilities;

use Illuminate\Support\Carbon;

class Utility
{
    public const ACTIVATION_CODE_DIGIT = 8;
    public const BASE_NAME = 'wls';

    const POSSIBLE_SECURED_KEY = [
        "pin", "password", "transaction_pin"
    ];

    /**
     * @return string
     */
    public static function generateWalletNumber(): string
    {
        return self::generateRandomNumbers(10);
    }

    /**
     * @return string
     */
    public static function generateOtp(): string
    {
        return self::generateRandomNumbers(6);
    }

    /**
     * @return string
     */
    public static function generateActivationCode(): string
    {
        return self::generateRandomNumbers(self::ACTIVATION_CODE_DIGIT);
    }
    /**
     * @param $digitNeeded
     * @return string
     */
    public static function generateRandomNumbers($digitNeeded): string
    {
        $random_number='';
        $count=0;
        while ($count < $digitNeeded) {
            $random_digit = mt_rand(1, 9);
            $random_number .= $random_digit;
            $count = strlen($random_number);
        }
        return $random_number;
    }

    /**
     * @return string
     */
    public static function generateRandomChars(): string
    {
        global $gen_txn_ref;
        $random_chars = '';
        $characters = array(
            "A", "B", "C", "D", "E", "F", "G", "H", "J", "K", "L", "M",
            "N", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z",
            "1", "2", "3", "4", "5", "6", "7", "8", "9"
        );

        $keys = array();
        while (count($keys) < 15) { //10 xters
            $x = mt_rand(0, count($characters) - 1);
            if (!in_array($x, $keys)) {
                $keys[] = $x;
            }
        }
        foreach ($keys as $key) {
            $random_chars .= $characters[$key];
        }
        return $random_chars;
    }

    /**
     * @return string
     */
    public static function generateTransactionReference(): string
    {
        return self::BASE_NAME."_".self::generateRandomChars().time();
    }

    /**
     * @param $accountNumber
     * @param $noOfChars
     * @param string $character
     * @return string
     */
    public static function maskAcctNumber($accountNumber, $noOfChars, string $character = '*'): string
    {
        return substr($accountNumber, 0, 3) . str_repeat($character, strlen($accountNumber) - $noOfChars) . substr($accountNumber, -3);
    }

    /**
     * @param string $text
     * @return string
     */
    public static function cleanAndSlugifyString(string $text): string
    {
        return preg_replace('/[^a-zA-Z0-9]/', "_", $text);
    }

    /**
     * @param array $data
     * @return array
     */
    public static function stripSensitiveData(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                self::stripSensitiveData($value);
            } else {
                if (in_array($key, self::POSSIBLE_SECURED_KEY)) {
                    $data[$key] = "***********************";
                }
            }
        }
        return $data;
    }

    /**
     * @return string
     */
    public static function generateSessionId(): string
    {
        return Carbon::now()->format("ymdHms").self::generateRandomNumbers(12);
    }
}
