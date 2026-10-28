# Daily Digest

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that reads your Linear workspace over MCP and reports what actually moved — and stays quiet about what didn't.

## What it does

- **The 09:00 digest.** Every morning it posts to `#feedback` covering the ten Linear projects with the most recent activity, skipping any that did not move.
- **On demand.** Mention it in a thread and ask about a specific project and window. If you name neither, it asks before reading anything.

Each project gets at most eight lines: where it stands, what shipped, what started, and what went blocked or overdue. Issues are named by identifier only (`APP-1191`), people are never named, and long lists are rolled up — "six issues shipped (INFWLD-79..87)" rather than six bullets. Empty headings are dropped instead of padded with "none". The backlog is ignored entirely; a queued task is not a change.

## How it is wired

`config/mcp.php` defines the Linear MCP client, and `routes/bot.php` registers the agent and its schedule:

```php
// config/mcp.php
'clients' => [
    'linear' => [
        'url' => env('LINEAR_MCP_URL', 'https://mcp.linear.app/mcp/readonly'),
        'token' => env('LINEAR_API_KEY'),
    ],
],

// routes/bot.php
Converse::agent('daily-digest', DailyDigestAgent::class)
    ->connection('slack')
    ->schedule('Post the daily digest for the last day. ...')
    ->in('slack', '#feedback')
    ->dailyAt('09:00');
```

- `app/Ai/Agents/DailyDigestAgent.php` takes its whole toolset from `Mcp::client('linear')->tools()` — there is no hand-written tool.
- `resources/views/instructions/daily-digest.blade.php` holds the reporting rules and stamps today's date into the prompt.

It only reads Linear. The default MCP URL is Linear's `readonly` endpoint, so nothing is created, updated, or commented on unless you point `LINEAR_MCP_URL` at the writable one and ask for it in the thread.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php

LINEAR_API_KEY=
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/daily-digest/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Invite the bot to `#feedback`, and change the channel or the time in `routes/bot.php` if you want them elsewhere. `composer dev` runs the server and a queue worker; the digest also needs the scheduler, so run `php artisan schedule:work` beside it (or a cron entry in production).

```bash
composer dev
```

## Tests

```bash
composer test
```
