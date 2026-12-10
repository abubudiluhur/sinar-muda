<?php
return [
    'app_name' => 'Sanggar Sinar Muda',
    'base_url' => '/sinar-muda', // Ubah menjadi '' jika di-deploy di root domain (mis. https://sanggarsinarmuda.id)
    'site_url' => 'http://localhost/sinar-muda', // Isi URL domain penuh saat production (mis. https://sanggarsinarmuda.id)
    'env'      => 'development', // Ubah ke 'production' saat online (otomatis mematikan display_errors)
    'db' => [
        'host'    => 'localhost',
        'name'    => 'db_gambang_kromong',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // Konfigurasi Midtrans Sandbox / Production
    // Isi Server Key & Client Key dari dashboard.sandbox.midtrans.com.
    // Jika dibiarkan kosong, sistem otomatis memakai mode Upload Bukti Transfer Manual.
    'midtrans' => [
        'is_production' => false,
        'server_key'    => '', // Contoh: 'SB-Mid-server-XXXXXXXXXXXXXXXXXXXX'
        'client_key'    => '', // Contoh: 'SB-Mid-client-XXXXXXXXXXXXXXXXXXXX'
    ],
    'seo' => [
        'default_desc' => 'Jasa pertunjukan musik tradisional Gambang Kromong Betawi & penyewaan alat musik lengkap untuk pernikahan, khitanan, dan acara adat di Jakarta & Jabodetabek.',
        'ga4_id'       => '', // Isi Measurement ID Google Analytics 4, misal: 'G-XXXXXXXXXX'
        'gsc_verify'   => '', // Isi kode verifikasi Google Search Console
    ],
];