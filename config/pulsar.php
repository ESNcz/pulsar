<?php

return [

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
