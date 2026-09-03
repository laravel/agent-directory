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

    'notion' => [
        'mcp_url' => env('NOTION_MCP_URL', 'https://mcp.notion.com/mcp'),
        'token' => env('NOTION_TOKEN'),
    ],

    'typefully' => [
        'mcp_url' => env('TYPEFULLY_MCP_URL', 'https://mcp.typefully.com/mcp'),
        'token' => env('TYPEFULLY_API_KEY'),
    ],

    'resend' => [
        'mcp_url' => env('RESEND_MCP_URL', 'https://mcp.resend.com/mcp'),
        'token' => env('RESEND_API_KEY'),
    ],

];
