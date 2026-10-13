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

    'qa' => [
        'base_url' => env('QA_BASE_URL'),
        'email' => env('QA_EMAIL'),
        'password' => env('QA_PASSWORD'),
        'channel' => env('QA_CHANNEL', '#qa'),
    ],

];
