<?php

/*
| Identitas toko untuk invoice & laporan. Ubah lewat file .env
| (STORE_NAME, STORE_ADDRESS, STORE_PHONE) lalu jalankan: php artisan config:clear
*/
return [
    'name' => env('STORE_NAME', 'Toko Elektronik Maju Jaya'),
    'address' => env('STORE_ADDRESS', 'Jl. Jenderal Sudirman No. 10, Palembang'),
    'phone' => env('STORE_PHONE', '0711-555000'),
];
