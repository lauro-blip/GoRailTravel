<?php

return [
    'allow_indexing' => (bool) env('SITE_ALLOW_INDEXING', false),

    'admin_seed' => [
        'email' => env('ADMIN_SEED_EMAIL'),
        'password' => env('ADMIN_SEED_PASSWORD'),
    ],
];
