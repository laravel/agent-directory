<?php

use App\Ai\Agents\SlackAgent;
use App\Bots\Middleware\OnlyAllowedUsers;
use App\Bots\Middleware\RateLimitPerUser;
use App\Bots\SlackHandler;
use Laravel\Converse\Facades\Converse;

// The agent answers mentions and direct messages, and follows any thread it is
// mentioned in. The handler takes the deterministic work: slash commands,
// button clicks, and emoji reactions.
Converse::agent('slack-agent', SlackAgent::class)
    ->connection('slack')
    ->withHandler(SlackHandler::class)
    ->middleware(OnlyAllowedUsers::class, RateLimitPerUser::class);
