# Social Writer

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that turns a line in Slack into short-form posts, drafted in [Typefully](https://typefully.com) over MCP, and keeps the publishing queue in order.

## What it does

- **Drafting.** Give it an angle and it writes one Typefully draft per platform — X, LinkedIn, Threads, Bluesky and Mastodon — tuned to each rather than the same text pasted five times. It defaults to X, LinkedIn and Bluesky when you name no platforms.
- **The queue.** Ask what goes out this week, what has no slot yet, or what collides. Queue items come back exactly as Typefully returned them, by title and slot, in the account's own timezone.

Drafting is the default. It schedules, reorders, publishes, or deletes only when you ask for it in that thread.

## How it is wired

`config/mcp.php` defines the Typefully MCP client, and `routes/bot.php` registers one agent:

```php
// config/mcp.php
'clients' => [
    'typefully' => [
        'url' => env('TYPEFULLY_MCP_URL', 'https://mcp.typefully.com/mcp'),
        'token' => env('TYPEFULLY_API_KEY'),
    ],
],

// routes/bot.php
Converse::agent('social-writer', SocialWriterAgent::class)
    ->connection('slack');
```

- `app/Ai/Agents/SocialWriterAgent.php` takes its toolset from `Mcp::client('typefully')->tools()`. Before building the prompt it calls `list_social_sets` and passes the accounts the key can reach into the instructions, so the agent is told its `social_set_id` rather than left to look one up.
- `resources/views/instructions/social-writer.blade.php` holds the per-platform voice, the exact `create_draft` payload shape, the queue rules, and the publishing guardrails. It branches on whether the key reaches one account, several, or none.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php

TYPEFULLY_API_KEY=
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/social-writer/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

The agent eval in `tests/Evals` runs only when an AI provider key is present.
