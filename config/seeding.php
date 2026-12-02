<?php

// Values used by database seeders. Read through config() rather than env()
// so seeding still works after `php artisan config:cache` on the server.
return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        // Leave empty to have a random password generated and printed once.
        'password' => env('ADMIN_PASSWORD'),
    ],
];
