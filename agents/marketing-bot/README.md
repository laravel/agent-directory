# Marketing Team

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit): a marketing lead with five specialists behind it, each a sub-agent exposed to the lead as a tool.

## What it does

Mention it in Slack with a request — position the launch, write the announcement post, audit the pricing page, draft the campaign — and the lead reads your "Brand Context" page in Notion, picks the specialist the request needs, writes a self-contained brief, and relays the result as a link plus a two-line summary.

| Specialist | Does | Delivers to |
| --- | --- | --- |
| `product_marketer` | Positioning, messaging, launch narratives, the Brand Context page | Notion |
| `content_marketer` | Blog posts, landing pages, case studies, guides | Notion |
| `social_media_coordinator` | Posts for X, LinkedIn, Threads, Bluesky, Mastodon | Typefully |
| `seo_specialist` | Audits, page hierarchy, internal linking, schema, keyword clusters | Notion |
| `email_specialist` | Campaigns: subject, preview text, body, segment | Resend |

If the Brand Context page does not exist, the lead asks a few sharp questions and has the product marketer create it from your answers.

Drafting is the default. It sends an email, publishes or schedules a post, or deletes anything only when you asked for it in that thread.

## How it is wired

`routes/bot.php` registers three MCP clients and one agent:

```php
Mcp::registerClient('notion', ...);
Mcp::registerClient('typefully', ...);
Mcp::registerClient('resend', ...);

Converse::agent('marketing-team', MarketingTeamAgent::class)
    ->connection('slack');
```

- `app/Ai/Agents/MarketingTeamAgent.php` is the lead. Its tools are the five specialists plus Notion, so it can read Brand Context itself.
- Each specialist in `app/Ai/Agents` implements `CanActAsTool`; its `description()` is what the lead routes on, and its instructions live in `resources/views/instructions`. `partials/specialist-rules.blade.php` is the shared half.
- `app/Ai/Tools/MarketingTools.php` resolves MCP tools per service and **skips any service without a token**. A specialist whose service is not configured returns its draft as text instead, and the lead says which tool is missing.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php

NOTION_TOKEN=
TYPEFULLY_API_KEY=
RESEND_API_KEY=

SLACK_BOT_TOKEN=
SLACK_WEBHOOK_SECRET=
```

The three service tokens are each optional — leave one out and that specialist falls back to text. Point your Slack app's Event Subscriptions at `https://your-app/converse/marketing-team/slack`. Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

`tests/Unit` covers the routing and the tool resolution. The agent eval in `tests/Evals` runs only when an AI provider key is present.
