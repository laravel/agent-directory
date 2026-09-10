<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file stores credentials and settings for third party services the
    | application talks to. The Slack allow list is a comma separated list
    | of member IDs; leave it empty to let the whole workspace take part.
    |
    */

    'slack' => [
        'allowed_users' => env('SLACK_ALLOWED_USERS'),
    ],

];
