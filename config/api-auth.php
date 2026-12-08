<?php

return [
    'key_hash' => env('API_KEY_HASH'),
    'header' => env('API_KEY_HEADER', 'X-API-Key'),

    // Batas percobaan API key salah per IP. Lewat batas, IP diblokir sementara (429).
    'max_failed_attempts' => (int) env('API_KEY_MAX_FAILED_ATTEMPTS', 10),
    'lockout_seconds' => (int) env('API_KEY_LOCKOUT_SECONDS', 300),

    // Setelah IP kena lockout sebanyak ini (dalam 24 jam), otomatis masuk blacklist.
    // auto_blacklist_hours = 0 berarti permanen sampai dihapus manual dari admin.
    'auto_blacklist_after_lockouts' => (int) env('API_KEY_AUTO_BLACKLIST_AFTER_LOCKOUTS', 3),
    'auto_blacklist_hours' => (int) env('API_KEY_AUTO_BLACKLIST_HOURS', 24),
];
