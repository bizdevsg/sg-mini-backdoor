<?php

return [
    'key_hash' => env('API_KEY_HASH'),
    'header' => env('API_KEY_HEADER', 'X-API-Key'),

    // Batas percobaan API key salah per IP. Lewat batas, IP diblokir sementara (429).
    'max_failed_attempts' => (int) env('API_KEY_MAX_FAILED_ATTEMPTS', 10),
    'lockout_seconds' => (int) env('API_KEY_LOCKOUT_SECONDS', 300),
];
