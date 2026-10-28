# Slack Agent

A small Slack bot built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that shows the two halves of [Laravel Converse](https://github.com/laravel/converse) working together: an AI agent for conversation, and a plain handler class for the deterministic bits.

## What it does

- **Chat.** Mention `@slack-agent` or send it a direct message and the agent replies. It follows any thread it is mentioned in, so follow-ups need no second mention.
- **Polls.** `/poll Ship on Friday? | Yes | No` posts a card with one button per option. Each click updates the tally in place. One vote per person; voting again changes it.
- **Summaries.** React to any message in a thread with :eyes: and the agent posts a three-bullet summary of the thread.
- **Who may use it.** Set `SLACK_ALLOWED_USERS` and everyone else gets a quiet ephemeral refusal instead of an answer.

## How it is wired

`routes/bot.php` registers one bot. The agent owns messages; the handler owns everything else:

```php
Converse::agent('slack-agent', SlackAgent::class)
    ->connection('slack')
    ->handler(SlackHandler::class)
    ->middleware(OnlyAllowedUsers::class, RateLimitPerUser::class);
```

- `app/Ai/Agents/SlackAgent.php` is the Laravel AI agent. Its instructions live in `resources/views/instructions/slack-agent.blade.php`.
- Its tools are the provider's hosted `WebSearch` and `CodeExecution`, so it can search the internet and run code in the provider's sandbox. No extra keys are needed; a provider that lacks either tool simply skips it.
- `app/Bots/SlackHandler.php` implements `HandlesCommands`, `HandlesActions`, and `HandlesReactions`. The poll's state is kept in thread meta, keyed by the card's message ID, and the :eyes: reaction hands the thread back to the agent with `$thread->prompt(...)`.

### Middleware

Middleware runs before the agent and before the handler, for **every** event — messages, slash commands, button clicks, and reactions alike. Each one either calls `$next($event)` to pass the event along or returns without calling it, which drops the event entirely. That makes it the one place to put a rule you want to hold everywhere, rather than repeating the same guard at the top of `handleCommand`, `handleAction`, and `handleReaction`.

Middleware classes live in `app/Bots/Middleware` and are resolved from the container; `php artisan make:bot-middleware` generates the skeleton. This bot registers two.

`OnlyAllowedUsers` compares the sender against `SLACK_ALLOWED_USERS` and drops anything from outside the list, after an ephemeral note so the person is not left staring at silence:

```php
public function handle(BotEvent $event, Closure $next): mixed
{
    $allowed = array_filter(array_map(trim(...), explode(',', (string) config('services.slack.allowed_users'))));

    if ($allowed !== [] && ! in_array($event->user()->id(), $allowed, true)) {
        $event->thread()->sendEphemeral(Markdown::make('Sorry, this bot is limited to a few people.'), $event->user());

        return null;
    }

    return $next($event);
}
```

An empty list allows the whole workspace, so the bot still works out of the box.

`RateLimitPerUser` caps each person at ten events a minute with Laravel's own `RateLimiter`, so one enthusiastic user cannot run up the model bill. No guard clause of its own: `attempt` stops running the callback once the limit is hit, which is already the "drop the event" contract.

```php
public function handle(BotEvent $event, Closure $next): mixed
{
    return RateLimiter::attempt(
        key: "slack-agent:{$event->user()->id()}",
        maxAttempts: 10,
        callback: fn () => $next($event),
        decaySeconds: 60,
    );
}
```

A middleware may also be a closure or an instance rather than a class name, which suits a one-line rule. Middleware only sees `BotEvent`, the interface behind every event type. Type-hint a concrete event, or check with `instanceof`, when a rule should apply to only some of them:

```php
->middleware(fn (BotEvent $event, Closure $next) => $next(
    $event instanceof Message ? $event->withText(trim($event->text())) : $event
));
```

Events are immutable, so a middleware rewrites one by passing a derived copy downstream — the `withText` above is what the handler and the agent then receive.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php
SLACK_ALLOWED_USERS=  # optional, comma separated member IDs; empty allows everyone
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/slack-agent/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

The command does not create slash commands, so you should add `/poll` on your Slack App's **Slash Commands** page, with the same `/converse/slack-agent/slack` URL. Running the command again points it at the new URL as well.

Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

The handler and the allow list middleware are covered with `Converse::fake()`. The agent eval runs only when an AI provider key is present.
