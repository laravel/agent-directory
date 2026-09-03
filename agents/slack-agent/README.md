# Slack Agent

A small Slack bot built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that shows the two halves of [Laravel Converse](https://github.com/laravel/converse) working together: an AI agent for conversation, and a plain handler class for the deterministic bits.

## What it does

- **Chat.** Mention `@slack-agent` or send it a direct message and the agent replies. It follows any thread it is mentioned in, so follow-ups need no second mention.
- **Polls.** `/poll Ship on Friday? | Yes | No` posts a card with one button per option. Each click updates the tally in place. One vote per person; voting again changes it.
- **Summaries.** React to any message in a thread with :eyes: and the agent posts a three-bullet summary of the thread.

## How it is wired

`routes/bot.php` registers one bot. The agent owns messages; the handler owns everything else:

```php
Converse::agent('slack-agent', SlackAgent::class)
    ->connection('slack')
    ->subscribeMentions()
    ->withHandler(SlackHandler::class);
```

- `app/Ai/Agents/SlackAgent.php` is the Laravel AI agent. Its instructions live in `resources/views/instructions/slack-agent.blade.php`.
- `app/Bots/SlackHandler.php` implements `HandlesCommands`, `HandlesActions`, and `HandlesReactions`. The poll's state is kept in thread meta, keyed by the card's message ID, and the :eyes: reaction hands the thread back to the agent with `$thread->ask(...)`.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php
SLACK_BOT_TOKEN=
SLACK_WEBHOOK_SECRET=
```

In your Slack app, point Event Subscriptions, Interactivity, and the `/poll` slash command at `https://your-app/converse/slack-agent/slack`, and subscribe to `app_mention`, `message.im`, `message.channels`, and `reaction_added`. Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

The handler is covered with `Converse::fake()`. The agent eval runs only when an AI provider key is present.
