<?php

return [
    'telebirr' => [
        'account_name' => env('TELEBIRR_ACCOUNT_NAME', 'Kindalem Tazeb Belete'),
        'account_number' => env('TELEBIRR_ACCOUNT_NUMBER', '0919967772'),
    ],
    'cbe' => [
        'bank_name' => env('CBE_BANK_NAME', 'Commercial Bank of Ethiopia'),
        'account_name' => env('CBE_ACCOUNT_NAME', 'Kindalem Tazeb Belete'),
        'account_number' => env('CBE_ACCOUNT_NUMBER', '1000774355654'),
    ],
    'manual_methods' => [
        'cbe_birr' => [
            'enabled' => filled(env('CBE_BIRR_ACCOUNT_NAME')) && filled(env('CBE_BIRR_ACCOUNT_NUMBER')),
            'account_name' => env('CBE_BIRR_ACCOUNT_NAME'),
            'account_number' => env('CBE_BIRR_ACCOUNT_NUMBER'),
        ],
        'bank_transfer' => [
            'enabled' => filled(env('BANK_TRANSFER_BANK_NAME'))
                && filled(env('BANK_TRANSFER_ACCOUNT_NAME'))
                && filled(env('BANK_TRANSFER_ACCOUNT_NUMBER')),
            'bank_name' => env('BANK_TRANSFER_BANK_NAME'),
            'account_name' => env('BANK_TRANSFER_ACCOUNT_NAME'),
            'account_number' => env('BANK_TRANSFER_ACCOUNT_NUMBER'),
        ],
    ],
    'vendor_plans' => [
        'daily' => [
            'key' => 'daily',
            'label' => 'Daily',
            'days' => 1,
            'amount' => 100,
        ],
        'weekly' => [
            'key' => 'weekly',
            'label' => 'Weekly',
            'days' => 7,
            'amount' => 500,
        ],
        'monthly' => [
            'key' => 'monthly',
            'label' => 'Monthly',
            'days' => 30,
            'amount' => 1000,
        ],
        'yearly' => [
            'key' => 'yearly',
            'label' => 'Yearly',
            'days' => 365,
            'amount' => 10000,
        ],
    ],
];
