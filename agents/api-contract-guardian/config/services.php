<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'contracts' => [
        'hosts' => array_filter(explode(',', (string) env('API_CONTRACT_HOSTS'))),
        'token' => env('API_CONTRACT_TOKEN'),
        'channel' => env('API_CONTRACT_CHANNEL', '#api-contracts'),
    ],

];
