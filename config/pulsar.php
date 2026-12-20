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
    | ESN Accounts: the setup downloads the lists of sections and national
    | organisations and the organisation's logo once; Settings → Organisation
    | can fetch them again (App\Support\Esn\EsnData). Until then, and when
    | ESN Accounts cannot be reached, the lists bundled in resources/data are used.
    */

    'esn_accounts' => [
        'url' => env('ESN_ACCOUNTS_URL', 'https://accounts.esn.org'),
        'timeout' => 30,
    ],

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

    /*
    |--------------------------------------------------------------------------
    | Updates
    |--------------------------------------------------------------------------
    |
    | New versions come from the GitHub Releases of this repository. The
    | scheduler checks once a day; an update runs only after an admin approves
    | it (Settings → Updates) or over SSH with `php artisan pulsar:update`.
    | api_url is only changed for testing.
    |
    */

    'updates' => [
        'repository' => env('PULSAR_UPDATE_REPOSITORY', 'ESNcz/pulsar'),
        'api_url' => env('PULSAR_UPDATE_API_URL', 'https://api.github.com'),
        'keep_releases' => 3,
        'keep_backups' => 3,
    ],

];
