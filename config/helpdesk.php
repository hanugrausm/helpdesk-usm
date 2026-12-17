<?php

return [
    'online_seed' => env('HELPDESK_ONLINE_SEED', false),
    'demo_passwords' => [
        'admin' => env('HELPDESK_ADMIN_PASSWORD'),
        'petugas' => env('HELPDESK_PETUGAS_PASSWORD'),
        'sari' => env('HELPDESK_SARI_PASSWORD'),
        'alya' => env('HELPDESK_ALYA_PASSWORD'),
        'bima' => env('HELPDESK_BIMA_PASSWORD'),
    ],
];
