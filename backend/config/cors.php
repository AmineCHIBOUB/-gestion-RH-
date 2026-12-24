<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_filter(explode(',', env('CORS_ORIGINS', 'http://localhost:4200'))),
    'allowed_headers' => ['*'],
    'supports_credentials' => true, // ✅ Pour Sanctum
];
