<?php

namespace App\Enum;

class TransactionType
{
    const DEPOSIT = 'DEPOSIT';
    const PAYOUT = 'PAYOUT';
    const KYC = 'KYC';
    const WALLET = 'WALLET';
    const COLLECTION = "Collection";
    const DISBURSEMENT = "Disbursement";
    const VIRTUAL_ACCOUNT = "Virtual Account";
    const TRANSFER = "Transfer";
    const USSD = "USSD";
    const QR = "QR";
    const CARD_PROCESSING_POS = "Card Processing POS";
    const CARD_PROCESSING_WEB = "Card Processing WEB";
    const CARD_WALLET_TRANSACTION = "Card Wallet Transaction";
    const WALLET_TO_WALLET = "Wallet to Wallet";
    const DEBIT = 'debit';
    const CREDIT = 'credit';
    const ADMIN = "Admin";

    const REVENUE_SPLIT = "Revenue Split";

    public static array $transactionsTypes = [
        self::COLLECTION, self::DISBURSEMENT
    ];

    public static array $paymentTypes = [
        self::COLLECTION => [
            self::VIRTUAL_ACCOUNT,
            self::CARD_PROCESSING_WEB,
            self::CARD_PROCESSING_POS,
            self::USSD
        ],
        self::DISBURSEMENT => [
            self::TRANSFER
        ]
    ];

    public static array $disbursements = [
        self::TRANSFER
    ];

    public static array $collections = [
        self::VIRTUAL_ACCOUNT, self::USSD, self::CARD_PROCESSING_WEB, self::CARD_PROCESSING_POS
    ];

    public static function types()
    {
        $types = [
            'DEPOSIT',
            'PAYOUT',
            'KYC',
        ];
        return $types;
    }
}
