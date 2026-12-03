<?php

return [
    'name' => 'AQWA Gym & Fitness Center',

    'whatsapp' => env('AQWA_WHATSAPP', '6285175375475'),
    'whatsapp_display' => '0851-7537-5475',
    'instagram' => env('AQWA_INSTAGRAM', 'https://www.instagram.com/aqwagymuber/'),

    'address' => env('AQWA_ADDRESS', 'Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung'),
    'address_short' => 'Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung',
    'maps_query' => 'Jl. AH. Nasution No.285, Pasanggrahan, Ujung Berung, Bandung',

    'open_time' => env('AQWA_OPEN_TIME', '07:00'),
    'close_time' => env('AQWA_CLOSE_TIME', '20:00'),

    'tripay' => [
        'mode' => env('TRIPAY_MODE', 'sandbox'),
        'api_key' => env('TRIPAY_API_KEY'),
        'private_key' => env('TRIPAY_PRIVATE_KEY'),
        'merchant_code' => env('TRIPAY_MERCHANT_CODE'),
        'callback_url' => env('TRIPAY_CALLBACK_URL'),
        'sandbox_url' => 'https://tripay.co.id/api-sandbox',
        'production_url' => 'https://tripay.co.id/api',
    ],

    /*
    | Transfer manual: rekening tujuan & instruksi.
    | Bisa diubah lewat .env tanpa menyentuh kode.
    */
    'manual' => [
        'enabled' => env('MANUAL_PAYMENT_ENABLED', true),
        'bank_name' => env('MANUAL_BANK_NAME', 'BANK TESTER'),
        'account_number' => env('MANUAL_ACCOUNT_NUMBER', '12345678'),
        'account_holder' => env('MANUAL_ACCOUNT_HOLDER', 'AQWA GYM & FITNESS CENTER'),
        'unique_code_min' => 1,
        'unique_code_max' => 999,
        'expires_hours' => env('MANUAL_EXPIRES_HOURS', 24),
    ],
];
