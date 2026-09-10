<?php

namespace App\Bots\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Converse\Contracts\BotEvent;

class RateLimitPerUser
{
    /**
     * Cap each person at ten events a minute so one user cannot run up the model bill.
     */
    public function handle(BotEvent $event, Closure $next): mixed
    {
        return RateLimiter::attempt(
            key: "slack-agent:{$event->user()->id()}",
            maxAttempts: 10,
            callback: fn () => $next($event),
            decaySeconds: 60,
        );
    }
}
