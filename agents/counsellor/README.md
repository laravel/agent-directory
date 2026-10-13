# Counsellor

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that does not answer alone. It puts your question to a council of four models — OpenAI, Anthropic, Gemini and xAI — then chairs them into one recommendation.

## What it does

Put a decision to it in Slack — rewrite the service, take the offer, ship on Friday — and it restates the question to every council member. They answer independently and in parallel, without seeing each other or the thread.

It then rules on what came back: its own recommendation first, an agreement score from 0 to 100 per member, a line of its own for real dissent, and what the council could not settle. A member without an API key, or one that fails, is reported rather than quietly dropped.

Small talk and questions about itself are answered directly, without sitting the council.

## How it is wired

`routes/bot.php` registers one agent:

```php
Converse::agent('counsellor', CounsellorAgent::class)
    ->connection('slack');
```

- `app/Ai/Agents/CounsellorAgent.php` is the chairman. Its instructions — how to score, how to handle dissent, and Slack's flavour of Markdown — live in `resources/views/instructions/counsellor.blade.php`.
- `app/Ai/Tools/ConsultCouncil.php` is the council. It fans the question out over `Concurrency::run()` with a 120 second timeout, one call per `Lab`, each on that provider's default model, and returns every answer verbatim. A member that throws returns its error as its answer.

The council reads nothing but your question and writes nothing back.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php
ANTHROPIC_API_KEY=
GEMINI_API_KEY=
XAI_API_KEY=

SLACK_BOT_TOKEN=
SLACK_WEBHOOK_SECRET=
```

Every council key is optional: a member without one is reported as absent, not silently skipped. Point your Slack app's Event Subscriptions at `https://your-app/converse/counsellor/slack`. Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

`tests/Unit/ConsultCouncilTest.php` covers the tool with faked providers. The agent eval runs only when an AI provider key is present.
