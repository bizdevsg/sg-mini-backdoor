<?php

return [
    // Alamat situs brosur, dasar link yang dibagikan sales.
    'site_url' => env('PRODUCT_SITE_URL'),

    // File GeoLite2 City dari MaxMind, untuk perkiraan lokasi pengunjung di statistik.
    'geoip_database' => env('GEOIP_DATABASE', storage_path('app/geoip/GeoLite2-City.mmdb')),

    // CORS khusus API brosur. Endpoint API lain tidak memakai daftar ini.
    'cors' => [
        'paths' => ['api/v2/sales/*', 'api/v2/brochure/*'],
        'allowed_origins' => [
            'https://bizdevsg.github.io',
            'http://localhost:4321',
        ],
    ],
];
