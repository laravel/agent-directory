<?php

use App\Ai\Agents\Assistant;
use App\Http\Guest;
use Illuminate\Http\Request;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', Assistant::class)
    ->connections([
        'api',
        // 'slack', 'telegram',
    ]);

// Without a session there is no guest to remember, so any caller the API
// middleware does not authenticate shares one guest's conversations.
Converse::resolveUsersUsing(fn (Request $request): object => $request->user() ?? new Guest);
