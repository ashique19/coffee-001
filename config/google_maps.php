<?php

return [
    'client_id' => env('GOOGLE_MAPS_CLIENT_ID', ''),
    'client_secret' => env('GOOGLE_MAPS_CLIENT_SECRET', ''),
    'redirect_uri' => env('GOOGLE_MAPS_REDIRECT_URI'),
    'scopes' => [
        'https://www.googleapis.com/auth/business.manage',
    ],
    'timeout_seconds' => (int) env('GOOGLE_MAPS_TIMEOUT', 30),
];
