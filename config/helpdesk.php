<?php

return [
    'default_site_name' => env('APP_NAME', 'Helpdesk USM'),
    'default_session_lifetime' => (int) env('SESSION_LIFETIME', 120),
    'default_expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),
    'online_seed' => env('HELPDESK_ONLINE_SEED', false),
    'demo_passwords' => [
        'admin' => env('HELPDESK_ADMIN_PASSWORD'),
        'petugas' => env('HELPDESK_PETUGAS_PASSWORD'),
        'sari' => env('HELPDESK_SARI_PASSWORD'),
        'alya' => env('HELPDESK_ALYA_PASSWORD'),
        'bima' => env('HELPDESK_BIMA_PASSWORD'),
    ],
];
