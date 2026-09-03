<?php

use App\Ai\Agents\MarketingTeamAgent;
use Laravel\Converse\Facades\Converse;
use Laravel\Mcp\Client;
use Laravel\Mcp\Facades\Mcp;

Mcp::registerClient('notion', fn (): Client => Client::web(config('services.notion.mcp_url'))
    ->withToken(fn (): string => config('services.notion.token')));

Mcp::registerClient('typefully', fn (): Client => Client::web(config('services.typefully.mcp_url'))
    ->withHeaders(['X-API-KEY' => config('services.typefully.token')]));

Mcp::registerClient('resend', fn (): Client => Client::web(config('services.resend.mcp_url'))
    ->withToken(fn (): string => config('services.resend.token')));

Converse::agent('marketing-team', MarketingTeamAgent::class)
    ->connection('slack')
    ->subscribeMentions();
