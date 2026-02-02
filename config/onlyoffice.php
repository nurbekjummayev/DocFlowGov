<?php

return [
    /*
    |--------------------------------------------------------------------------
    | ONLYOFFICE Document Server URL
    |--------------------------------------------------------------------------
    |
    | The URL where ONLYOFFICE Document Server is running (for browser).
    |
    */
    'url' => env('ONLYOFFICE_URL', 'http://localhost:8081'),

    /*
    |--------------------------------------------------------------------------
    | Internal App URL (for Docker)
    |--------------------------------------------------------------------------
    |
    | The URL ONLYOFFICE uses to fetch documents from your app.
    | Since ONLYOFFICE runs in Docker, it can't access *.test domains.
    | Use host.docker.internal to reach the host machine.
    |
    */
    'internal_url' => env('ONLYOFFICE_INTERNAL_URL', 'http://host.docker.internal'),

    /*
    |--------------------------------------------------------------------------
    | JWT Secret
    |--------------------------------------------------------------------------
    |
    | The secret key used to sign JWT tokens for ONLYOFFICE.
    |
    */
    'jwt_secret' => env('ONLYOFFICE_JWT_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | JWT Header
    |--------------------------------------------------------------------------
    |
    | The header name used to pass the JWT token.
    |
    */
    'jwt_header' => env('ONLYOFFICE_JWT_HEADER', 'Authorization'),
];
