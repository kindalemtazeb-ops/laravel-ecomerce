<?php

return [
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
];
