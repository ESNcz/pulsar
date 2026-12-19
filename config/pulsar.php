<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Installation
    |--------------------------------------------------------------------------
    |
    | "installed" locks the setup wizard (/setup) and `pulsar:install` once the
    | site is set up. Until then /setup is open to anyone – install right
    | after deploying.
    |
    */

    'installed' => (bool) env('APP_INSTALLED', false),

    /*
    |--------------------------------------------------------------------------
    | ESN organisation
    |--------------------------------------------------------------------------
    |
    | The local section (resources/data/sections.json, e.g. AT-WIEN-UAS) or
    | national organisation (resources/data/countries.json, e.g. CZ) this
    | site belongs to.
    |
    */

    'organisation_code' => env('ESN_ORGANISATION_CODE'),

    /*
    |--------------------------------------------------------------------------
    | Admin account
    |--------------------------------------------------------------------------
    |
    | The single admin who can sign in to /admin. The password is stored as a
    | bcrypt hash; generate one with `php artisan pulsar:admin-password`.
    | When either value is empty, nobody can sign in.
    |
    */

    'admin' => [
        'username' => env('ADMIN_USERNAME'),
        'password_hash' => env('ADMIN_PASSWORD_HASH'),
    ],

];
