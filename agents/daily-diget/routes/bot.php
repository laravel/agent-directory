<?php

use App\Ai\Agents\DailyDigestAgent;
use Laravel\Converse\Facades\Converse;
use Laravel\Mcp\Client;
use Laravel\Mcp\Facades\Mcp;


Mcp::registerClient('linear', fn (): Client => Client::web(config('services.linear.mcp_url'))
    ->withToken(fn (): string => config('services.linear.token')));

Converse::agent('larabot', DailyDigestAgent::class)
    ->connection('slack')
    ->integrations('linear', 'github')
    ->subscribeMentions();
