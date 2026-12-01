<?php

return [
    // CORS khusus API brosur. Endpoint API lain tidak memakai daftar ini.
    'cors' => [
        'paths' => ['api/v1/sales/*', 'api/v1/brochure/*'],
        'allowed_origins' => [
            'https://bizdevsg.github.io',
            'http://localhost:4321',
        ],
    ],
];
