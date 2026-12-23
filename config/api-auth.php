<?php

return [
    'key_hash' => env('API_KEY_HASH'),
    'header' => env('API_KEY_HEADER', 'X-API-Key'),

    // Batas percobaan API key salah per IP. Lewat batas, IP diblokir sementara (429).
    'max_failed_attempts' => (int) env('API_KEY_MAX_FAILED_ATTEMPTS', 10),
    'lockout_seconds' => (int) env('API_KEY_LOCKOUT_SECONDS', 300),

    // API v2: batas request per menit per klien, dan lama klien boleh memakai ulang respons tanpa bertanya (detik).
    'v2_rate_limit' => (int) env('API_V2_RATE_LIMIT', 120),
    'v2_cache_max_age' => (int) env('API_V2_CACHE_MAX_AGE', 60),
];
