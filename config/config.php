<?php

return [
    // 'api_url' => 'https://infinity.fleekcommerce.com/device/sync-attendance',
    'api_url' => 'https://dbl.fleekcommerce.com/api/device/sync-attendance',
    // 'api_url' => 'http://127.0.0.1:8000/device/sync-attendance',
    // 'api_url' => 'http://127.0.0.1:8000/api/device/sync-attendance',
    'api_token' => 'YOUR_TOKEN_HERE',

    'device' => [
        'ip' => '192.168.0.195',
        'port' => 80,
        'protocol' => 'http',
        'username' => 'admin',
        'password' => 'Hik@112233',
        'serial' => 'HIKVISION_DS-K1T320EFWX-B',
        'verify_ssl' => false,
        'timeout' => 30,
    ],

    'sync_interval' => 60
];
