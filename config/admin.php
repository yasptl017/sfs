<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hard-coded temporary administrator
    |--------------------------------------------------------------------------
    |
    | A built-in "break glass" administrator login that always works, even on a
    | fresh database that has never been seeded. On a successful match the user
    | row is created (or refreshed) with role = admin and logged in. It is a
    | bootstrap credential only: once a proper admin exists, change these values
    | (via the env vars below) or disable it by setting TEMP_ADMIN_ENABLED=false.
    |
    */

    'temp_admin' => [
        'enabled' => (bool) env('TEMP_ADMIN_ENABLED', true),
        'username' => env('TEMP_ADMIN_USERNAME', 'superadmin'),
        'password' => env('TEMP_ADMIN_PASSWORD', 'Sfs@Admin2026'),
        'name' => env('TEMP_ADMIN_NAME', 'Temporary Administrator'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Initial logins file
    |--------------------------------------------------------------------------
    |
    | CSV of the first division and range logins to provision, with columns:
    | office, role, username, temporary_password. The admin "Initial Logins"
    | screen reads this file to create (and later refresh) those accounts.
    |
    */

    'initial_logins_path' => env('INITIAL_LOGINS_PATH', database_path('data/initial_logins.csv')),

];
