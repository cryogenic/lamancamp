<?php

return [
    'mode' => env('TOYYIBPAY_MODE', 'sandbox'),

    'sandbox' => [
        'secret' => env('TOYYIBPAY_SANDBOX_SECRET_KEY', ''),
        'category' => env('TOYYIBPAY_SANDBOX_CATEGORY_CODE', ''),
        'api_url' => env('TOYYIBPAY_SANDBOX_API_URL', 'https://dev.toyyibpay.com/index.php/api/'),
        'host' => env('TOYYIBPAY_SANDBOX_HOST', 'https://dev.toyyibpay.com'),
    ],

    'live' => [
        'secret' => env('TOYYIBPAY_LIVE_SECRET_KEY', ''),
        'category' => env('TOYYIBPAY_LIVE_CATEGORY_CODE', ''),
        'api_url' => env('TOYYIBPAY_LIVE_API_URL', 'https://toyyibpay.com/index.php/api/'),
        'host' => env('TOYYIBPAY_LIVE_HOST', 'https://toyyibpay.com'),
    ],
];
