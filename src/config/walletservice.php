<?php

return [
    /** Globus */
    'globus_base_url' => env('GLOBUS_BASE_URL'),
    'globus_auth_token_base_url' => env('GLOBUS_AUTH_TOKEN_BASE_URL'),
    'globus_username' => env('GLOBUS_USERNAME'),
    'globus_password' => env('GLOBUS_PASSWORD'),
    'globus_scope' => env('GLOBUS_SCOPE'),
    'globus_client_id' => env('GLOBUS_CLIENT_ID'),
    'globus_secret_key' => env('GLOBUS_SECRET_KEY'),
    'globus_linked_partner_account_number' => env('GLOBUS_LINKED_PARTNER_ACCOUNT_NUMBER'),
    'globus_bank_parmanent_prefix' => env('GLOBUS_BANK_PARMANENT_PREFIX'),
    'globus_bank_onetime_prefix' => env('GLOBUS_BANK_ONETIME_PREFIX'),
    'globus_default_city' => env('GLOBUS_DEFAULT_CITY'),
    'globus_default_state' => env('GLOBUS_DEFAULT_STATE'),
    'globus_default_gender' => env('GLOBUS_DEFAULT_GENDER'),
    'globus_default_marital_status' => env('GLOBUS_DEFAULT_MARITAL_STATUS'),
    'globus_default_address' => env('GLOBUS_DEFAULT_ADDRESS'),
    'globus_default_email' => env('GLOBUS_DEFAULT_EMAIL'),
    'globus_default_mobile' => env('GLOBUS_DEFAULT_MOBILE'),  
    'globus_default_dob' => env('GLOBUS_DEFAULT_DOB'),

    /** Fidelity */
    'fidelity_base_url' => env('FIDELITY_BASE_URL'),
    'fidelity_api_key' => env('FIDELITY_API_KEY'),
    'fidelity_secret_key' => env('FIDELITY_SECRET_KEY'),
    
    /** Dojah */
    'dojah_base_url' => env('DOJAH_BASE_URL'),
    'dojah_secret_key' => env('DOJAH_SECRET_KEY'),
    'dojah_app_id' => env('DOJAH_APP_ID'),
    'dojah_test_bvn' => env('DOJAH_TEST_BVN'),
    'dojah_test_nin' => env('DOJAH_TEST_NIN'),

    //retry
    'webhook_retry_attempt' => env('WEBHOOK_RETRY_ATTEMPT'),
    'webhook_retry_wait' => env('WEBHOOK_RETRY_WAIT'),
    'mozfin_uniswitch_webhook_url' => env('MOZFIN_UNISWITCH_WEBHOOK_URL'),

    'parallex_base_url' => env('PARALLEX_BASE_URL'),
    'parallex_username' => env('PARALLEX_USERNAME'),
    'parallex_password' => env('PARALLEX_PASSWORD'),
    'parallex_merchant_id' => env('PARALLEX_MERCHANT_ID'),

    'hillpost_base_url' => env('HILLPOST_BASE_URL'),
    'hillpost_api_key' => env('HILLPOST_API_KEY'),
    'hillpost_merchant_code' => env('HILLPOST_MERCHANT_CODE'),

];
