<?php

return [
    'name' => 'AQWA Gym & Fitness Center',

    /*
    | URL publik project ini. Dipakai sebagai fallback saat mengambil gambar
    | (tanda tangan / foto member) yang file fisiknya tidak ada di folder ini.
    */
    'public_url' => env('AQWA_PUBLIC_URL', 'https://aqwa.sportainmentrabbani.id'),

    /*
    | Path folder project lain yang berbagi database (opsional).
    | Di lokal biasanya cukup ../aqwa-stagging dan ../sportainment-stagging,
    | tapi di server nama foldernya bisa berbeda. Isi lewat .env kalau beda.
    */
    'sibling_paths' => array_values(array_filter([
        env('AQWA_SIBLING_PATH'),
        env('SPORTAINMENT_SIBLING_PATH'),
    ])),

    /*
    | Kode QR statis yang ditempel di pintu masuk gym. User memindai QR ini
    | dari halaman presensi untuk check-in / check-out. Ganti nilainya di
    | .env kalau QR lama dicetak ulang.
    */
    'gym_qr_code' => env('AQWA_GYM_QR_CODE', 'AQWA-GYM-GATE'),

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

        /*
        | Siapa yang menanggung biaya admin Tripay: 'merchant' atau 'customer'.
        | Kalau 'merchant', biaya admin dihitung dan ditambahkan ke nominal.
        */
        'fee_borne_by' => env('TRIPAY_FEE_BORNE_BY', 'merchant'),

        // Halaman simulasi pembayaran (untuk testing lokal)
        'simulator' => env('TRIPAY_SIMULATOR', false),

        'fees' => [
            'va_flat' => (int) env('TRIPAY_FEE_VA', 4250),
            'va_bca' => (int) env('TRIPAY_FEE_VA_BCA', 5500),
            'ewallet_percent' => (float) env('TRIPAY_FEE_EWALLET_PERCENT', 3),
            'qris_percent' => (float) env('TRIPAY_FEE_QRIS_PERCENT', 0.7),
            'qris_flat' => (int) env('TRIPAY_FEE_QRIS_FLAT', 750),
        ],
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

    /*
    | QRIS statis (manual): customer scan lalu konfirmasi sendiri.
    | Taruh gambar QR merchant di public/assets/img/qris-statis.png
    | lalu isi QRIS_STATIC_IMAGE=assets/img/qris-statis.png
    */
    'qris_static' => [
        'enabled' => env('QRIS_STATIC_ENABLED', true),
        'image' => env('QRIS_STATIC_IMAGE', 'assets/img/qris-statis.png'),
        'merchant_name' => env('QRIS_STATIC_MERCHANT', 'AQWA GYM & FITNESS CENTER'),
        'note' => env('QRIS_STATIC_NOTE', 'Scan dengan aplikasi bank atau e-wallet apa pun yang mendukung QRIS.'),
    ],
];
