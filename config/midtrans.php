<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration
    |--------------------------------------------------------------------------
    | Credentials are read from .env
    |
    | MIDTRANS_SERVER_KEY = your server key
    | MIDTRANS_CLIENT_KEY = your client key
    | MIDTRANS_IS_PRODUCTION = false (sandbox) | true (production)
    */

    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
];
