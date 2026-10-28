# Marketing Team

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit): a marketing lead that drafts in Notion with Laravel AI skills, and a distribution agent that alone holds Typefully and Resend.

## What it does

Mention it in Slack with a request — position the launch, write the announcement post, audit the pricing page, draft the campaign — and the lead reads your "Brand Context" page in Notion, drafts what it can in Notion, briefs the distribution agent for social posts and email, and replies as a link plus a two-line summary.

| Agent | Skill | Does | Delivers to |
| --- | --- | --- | --- |
| lead | `positioning` | Positioning, messaging, launch narratives, the Brand Context page | Notion |
| lead | `long-form` | Blog posts, landing pages, case studies, guides | Notion |
| lead | `seo-audit` | Audits, page hierarchy, internal linking, schema, keyword clusters | Notion |
| `distribution` | `social-posts` | Posts for X, LinkedIn, Threads, Bluesky, Mastodon | Typefully |
| `distribution` | `email-campaign` | Campaigns: subject, preview text, body, segment | Resend |

If the Brand Context page does not exist, the lead asks a few sharp questions and creates it from your answers with the `positioning` skill.

Drafting is the default. It sends an email, publishes or schedules a post, or deletes anything only when you asked for it in that thread.

## How it is wired

`config/mcp.php` defines three MCP clients — `notion`, `typefully` and `resend` — and `routes/bot.php` registers one agent:

```php
Converse::agent('marketing-team', MarketingTeamAgent::class)
    ->connection('slack');
```

- `app/Ai/Agents/MarketingTeamAgent.php` is the lead. Its tools are Notion and the distribution agent; it never connects to Typefully or Resend.
- `app/Ai/Agents/DistributionAgent.php` implements `CanActAsTool`, and its tools are Typefully and Resend only — the two places a message can leave the building.
- Skills are `SKILL.md` files grouped by agent — `resources/skills/marketing-team` and `resources/skills/distribution` — and each agent's `skills()` points at its own folder, so neither can load the other's.
- `app/Ai/Tools/MarketingTools.php` resolves MCP tools per service and **skips any service without a token**. A deliverable whose service is not configured comes back as text instead, and the lead says which tool is missing.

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
```

The three service tokens are each optional — leave one out and its deliverables fall back to text.

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/marketing-team/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

`tests/Unit` covers the routing and the tool resolution. The agent eval in `tests/Evals` runs only when an AI provider key is present.
