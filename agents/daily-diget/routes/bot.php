<?php

use App\Ai\Agents\DailyDigestAgent;
use Laravel\Converse\Facades\Converse;
use Laravel\Mcp\Client;
use Laravel\Mcp\Facades\Mcp;

Mcp::registerClient('linear', fn (): Client => Client::web(config('services.linear.mcp_url'))
    ->withToken(fn (): string => config('services.linear.token')));

Converse::agent('daily-digest', DailyDigestAgent::class)
    ->connection('slack')
    ->subscribeMentions()
    ->schedule('Post the daily digest for the last day. Cover the ten Linear projects with the most recent activity, skipping any that did not move.')
    ->in('slack', '#feedback')
    ->dailyAt('09:00');
