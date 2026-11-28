<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Office Email Domain
    |--------------------------------------------------------------------------
    |
    | When set, employees can only be created with (and log in using) an
    | official office email address on this domain. Leave it empty to accept
    | any valid email address.
    |
    */

    'office_email_domain' => env('OFFICE_EMAIL_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Seeded Administrator
    |--------------------------------------------------------------------------
    |
    | The first administrator account created by AdminUserSeeder. Override
    | these values in the environment and change the password after the very
    | first login.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'System Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@psms.local'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
