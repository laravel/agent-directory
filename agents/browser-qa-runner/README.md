# Browser QA Runner

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that walks your critical user flows in a real browser, captures evidence when a step fails, and drafts bug reports a developer can reproduce.

## What it does

**On a schedule.** Every night at 06:00 it runs each flow in `flows.md` against staging and posts one line per flow to `#qa` — passed, failed at which step, or flaky — with a draft bug report for each consistent failure. It never files bugs on its own.

**On a mention.** "We just deployed to staging — check signup, checkout, and password reset." It writes each flow as steps with an expected outcome, walks them, and on any mismatch captures a screenshot, the exact console text, and the failed requests. Each failure is retried once, so a flaky result is labelled flaky rather than reported as a bug.

Consistent failures are reduced to a minimal reproduction and deduplicated — one report per defect, however many flows it broke. Filing writes the report to `bugs/{slug}.md`, once someone in the thread approves.

| Skill | Does |
| --- | --- |
| `run-flows` | Walks flows step by step, checks each against its expected outcome, captures evidence |
| `bug-report` | Reduces a consistent failure to a minimal reproduction and drafts one report |

## How it is wired

`routes/bot.php` registers the agent and its schedule:

```php
Converse::agent('browser-qa-runner', BrowserQaRunnerAgent::class)
    ->connection('slack')
    ->schedule('Run the nightly smoke test: every flow in flows.md. Post pass or fail per flow. Do not file bug reports.')
    ->in('slack', config('services.qa.channel'))
    ->dailyAt('06:00');
```

- `app/Ai/Agents/BrowserQaRunnerAgent.php` is the agent. It implements `HasSkills`, and loads each skill from `resources/skills` only when it reaches that step.
- `resources/skills/run-flows/flows.md` lists the standing flows. Edit it to match your app.
- The browser is [Browser Use](https://browser-use.com)'s cloud browser over MCP — see `config/mcp.php`.
- Bug reports are written with laravel/ai's filesystem tools. `ListFiles` and `ReadFile` run freely for deduplication; `WriteFile` calls `requireApproval()`, so Converse posts an approve / reject card in the thread before it runs.
- When `LINEAR_API_KEY` is set, it gets Linear's tools to check for an existing issue before drafting a duplicate. Only the tools Linear marks `readOnlyHint` run freely; every other one waits for approval, the same as filing.

**What it will and will not do.** It tests the environment in `QA_BASE_URL`, and a real customer account only when someone confirms it. It uses test cards only, and stops to ask before a form that creates a real record, spends money, or messages someone. A flow with a skipped step is incomplete, never passing.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=             # the default provider in config/ai.php

QA_BASE_URL=https://staging.example.com
QA_EMAIL=                   # a throwaway staging account
QA_PASSWORD=                # sent to your AI provider so the agent can sign in
# QA_CHANNEL=#qa

BROWSER_USE_API_KEY=        # from cloud.browser-use.com
LINEAR_API_KEY=             # optional: check Linear for existing issues
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/browser-qa-runner/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Invite the bot to the channel. Bug reports go to the default filesystem disk; set `FILESYSTEM_DISK=s3` in production so they outlive a deploy.

```bash
composer dev
```

The nightly run also needs the scheduler: run `php artisan schedule:work` beside it, or a cron entry in production.

## Tests

```bash
composer test
```

`tests/Unit` covers the wiring — the skills, the Browser Use and Linear tools against a faked MCP server, the approval gate, and the schedule. The evals in `tests/Evals` run only when an AI provider key is present.

Ported from [Browser QA Runner](https://www.evedirectory.com/agents/browser-qa-runner) on the Eve directory.
