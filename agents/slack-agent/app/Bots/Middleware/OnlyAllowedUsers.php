<?php

namespace App\Bots\Middleware;

use Closure;
use Laravel\Converse\Contracts\BotEvent;
use Laravel\Converse\Markdown;

class OnlyAllowedUsers
{
    /**
     * Drop every event from a user outside the allow list; an empty list allows everyone.
     */
    public function handle(BotEvent $event, Closure $next): mixed
    {
        $allowed = array_filter(array_map(trim(...), explode(',', (string) config('services.slack.allowed_users'))));

        if ($allowed !== [] && ! in_array($event->user()->id(), $allowed, true)) {
            $event->thread()->sendEphemeral(
                Markdown::make('Sorry, this bot is limited to a few people.'),
                $event->user(),
            );

            return null;
        }

        return $next($event);
    }
}
