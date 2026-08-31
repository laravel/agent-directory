<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'linear' => [
        'mcp_url' => env('LINEAR_MCP_URL', 'https://mcp.linear.app/mcp/readonly'),
        'token' => env('LINEAR_API_KEY'),

    ],

];
