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

    'github' => [
        'mcp_url' => env('GITHUB_MCP_URL', 'https://api.githubcopilot.com/mcp/'),
        'toolsets' => env('GITHUB_MCP_TOOLSETS', 'repos,issues,pull_requests,actions'),
        'token' => env('GITHUB_TOKEN'),
        'repository' => env('GITHUB_REPO'),
        'branch_prefix' => env('GITHUB_BRANCH_PREFIX', 'maintainer/'),
        'review_channel' => env('GITHUB_REVIEW_CHANNEL', '#code-review'),
    ],

];
