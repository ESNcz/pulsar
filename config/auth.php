<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | Pulsar authenticates through its own "pulsar" guard. Today it is backed
    | by the single admin from `.env` (see config/pulsar.php); later it can be
    | switched to Keycloak by swapping the provider, without touching the app.
    |
    */

    'defaults' => [
        'guard' => 'pulsar',
        'passwords' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    */

    'guards' => [
        'pulsar' => [
            'driver' => 'session',
            'provider' => 'env_admin',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | "env-admin" is registered in AppServiceProvider and resolves the single
    | admin account from config('pulsar.admin').
    |
    */

    'providers' => [
        'env_admin' => [
            'driver' => 'env-admin',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
