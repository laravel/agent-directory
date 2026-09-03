<?php

use App\Ai\Agents\SocialWriterAgent;
use Laravel\Converse\Facades\Converse;
use Laravel\Mcp\Client;
use Laravel\Mcp\Facades\Mcp;

Mcp::registerClient('typefully', fn (): Client => Client::web(config('services.typefully.mcp_url'))
    ->withToken(fn (): string => config('services.typefully.token')));

Converse::agent('nuno_ai', SocialWriterAgent::class)
    ->connection('slack')
    ->subscribeMentions();
