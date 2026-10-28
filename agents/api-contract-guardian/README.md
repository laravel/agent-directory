# API Contract Guardian

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that catches drift between your API spec, what the service actually returns, and what the docs tell consumers — then drafts the changelog, migration notes, and doc fixes.

## What it does

**On a schedule.** Every weekday at 12:00 it runs a drift check over every surface in `contracts.md`, records what drifted, and posts the new drift to `#api-contracts` — one line per drift, naming who it breaks. It stays silent when nothing new drifted, and it never publishes a report.

**On a mention.** Paste a spec, a response, or just name an endpoint:

- "Does `/v2/invoices` still match the spec?" → a drift check on that surface;
- "Write migration notes for the invoices change" → a changelog, before-and-after migration notes, doc corrections, and proposed tracker issues;
- "Publish it" → the report is written to `reports/{date}-{slug}.md`, once someone in the thread approves.

Every difference is classified as `breaking`, `behavioral`, `undocumented`, `docs`, or `deprecation`, and nothing is called breaking without saying who breaks and how.

| Skill | Does |
| --- | --- |
| `drift-check` | Gathers spec, behavior, and docs, diffs them, classifies each difference, and records it |
| `migration-notes` | Turns recorded drift into a changelog, migration notes, doc fixes, and tracker issues |

## How it is wired

`routes/bot.php` registers the agent and its schedule:

```php
Converse::agent('api-contract-guardian', ApiContractGuardianAgent::class)
    ->connection('slack')
    ->schedule('Run the daily drift check on every surface in contracts.md. Record what drifted and post the new drift. Do not publish a report.')
    ->in('slack', config('services.contracts.channel'))
    ->weekdays()
    ->dailyAt('12:00');
```

- `app/Ai/Agents/ApiContractGuardianAgent.php` is the agent. It implements `HasSkills`, and loads each skill from `resources/skills` only when it reaches that step.
- `resources/skills/drift-check/contracts.md` lists the watched surfaces and the endpoints the agent may probe. Edit it to match your API.
- `ProbeEndpointTool` observes real behavior. It allows only `GET`, `HEAD`, and `OPTIONS`, only on the hosts in `API_CONTRACT_HOSTS`, and never follows a redirect off them.
- `RecordDriftTool` appends to a drift ledger (`drifts.json` on the default disk) and says whether a drift is new, so the daily check reports only what changed.
- Reports are written with laravel/ai's `WriteFile` tool, which calls `requireApproval()`, so Converse posts an approve / reject card in the thread before it runs.
- Code execution lets it diff large responses in a sandbox rather than by eye.
- Postman (specs) and Notion (docs) connect over MCP when their tokens are set, and are skipped otherwise — paste the spec or docs into the thread instead.

**What it will and will not do.** It sends only safe, idempotent requests, to the hosts you configured. It keeps keys out of every message and report. Publishing waits for a human, and the scheduled check never publishes.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=             # the default provider in config/ai.php

API_CONTRACT_HOSTS=api.staging.example.com   # comma-separated; the only hosts it may probe
API_CONTRACT_TOKEN=         # a staging test token, never a customer's
# API_CONTRACT_CHANNEL=#api-contracts

POSTMAN_API_KEY=            # optional: read specs from Postman
NOTION_TOKEN=               # optional: read docs from Notion
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/api-contract-guardian/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Invite the bot to the channel. Reports and the drift ledger go to the default filesystem disk; set `FILESYSTEM_DISK=s3` in production so they outlive a deploy.

```bash
composer dev
```

The daily check also needs the scheduler: run `php artisan schedule:work` beside it, or a cron entry in production.

## Tests

```bash
composer test
```

`tests/Unit` covers the wiring — the skills, the probe's guardrails, the ledger, the approval gate, and the schedule. The evals in `tests/Evals` run only when an AI provider key is present.

Ported from [API Contract Guardian](https://www.evedirectory.com/agents/api-contract-guardian) on the Eve directory.
