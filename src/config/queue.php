<?php

return [


    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection information for each server that
    | is used by your application. A default configuration has been added
    | for each back-end shipped with Laravel. You are free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'core' => [
            'driver' => 'redis',
            'connection' => 'default',
            // 'table' => 'jobs',
            'queue' => 'core',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'failed_jobs',
            ],
        ],

        'disbursement' => [
            'driver' => 'redis',
            'connection' => 'default',
            // 'table' => 'disbursements_jobs',
            'queue' => 'disbursement',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'disbursements_failed_jobs',
            ],
        ],

        'collection' => [
            'driver' => 'redis',
            'connection' => 'default',
            // 'table' => 'collections_jobs',
            'queue' => 'collection',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'collections_failed_jobs',
            ],
        ],

        'virtualaccount' => [
            'driver' => 'redis',
            'connection' => 'default',
            // 'table' => 'virtualaccounts_jobs',
            'queue' => 'virtualaccount',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'virtualaccount_failed_jobs',
            ],
        ],

        'webhook' => [
            'driver' => 'database',
            'table' => 'webhooks_jobs',
            'queue' => 'webhook',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'webhooks_failed_jobs',
            ],
        ],

        'settlement' => [
            'driver' => 'database',
            'table' => 'settlement_jobs',
            'queue' => 'settlement',
            'retry_after' => 90,
            'after_commit' => false,
            'failed' => [
                'driver' => 'database-uuids',
                'database' => env('DB_CONNECTION', 'mysql'),
                'table' => 'settlement_failed_jobs',
            ],
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => 'localhost',
            'queue' => 'default',
            'retry_after' => 90,
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => false,
        ],

    ],

];
