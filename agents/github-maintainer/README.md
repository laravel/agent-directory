# GitHub Maintainer

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that maintains one GitHub repository: it sweeps the open pull requests on a schedule and reviews them in the channel, or you mention it with a task and it plans, builds, and audits the fix.

## What it does

**On a schedule.** Every hour on weekdays it sweeps the open pull requests, audits the ones pushed to since the last pass, and posts one summary line per pull request to `#code-review` — skipping drafts and anything unchanged. A sweep only reads and reports: it comments on nothing, and it stays silent when nothing moved.

**On a mention.** What you paste decides where it starts:

- a task or an issue link → the whole pipeline;
- a pull request link → straight to the auditor, rather than building the same work twice;
- a red pull request → audit first, then push a fix to that same branch;
- a question about the repository → answered directly from the GitHub tools.

It reacts 👀 on your message while it works and swaps it for ✅ when it is done — and takes 👀 off even when it stops early, so a message still wearing one means it is still working.

Four collaborators do the work, each a sub-agent with its own tools:

| Collaborator | Does | Tools |
| --- | --- | --- |
| `triager` | Type, priority, complexity, and whether the request is actionable at all | read-only |
| `planner` | Reads the repository and returns a plan with acceptance criteria | read-only |
| `contributor` | Works the plan on a branch and opens a draft pull request | writable |
| `auditor` | Reads only the diff, CI, and the criteria — never the contributor's account of its own work | read-only |

A request the triager finds unactionable stops there and comes back as a question. What each run learns goes into the repository's `AGENT.md`.

## How it is wired

`routes/bot.php` registers two GitHub MCP clients — the read-only one pinned by the server itself, not by prompt — and the schedule:

```php
Mcp::registerClient('github', fn (): Client => $github(['X-MCP-Readonly' => 'true']));
Mcp::registerClient('github-write', fn (): Client => $github());

Converse::agent('github-maintainer', GitHubMaintainerAgent::class)
    ->connection('slack')
    ->subscribeMentions()
    ->schedule('Sweep the open pull requests and audit the ones pushed to in the last hour.')
    ->in('slack', config('services.github.review_channel'))
    ->weekdays()
    ->hourlyAt(15);
```

- `app/Ai/Agents/GitHubMaintainerAgent.php` is the maintainer; its tools are the four collaborators plus read-only GitHub. It routes and relays, and drafts nothing itself.
- `app/Ai/Tools/GitHub.php` hands out `readOnly()` and `writable()` tool sets and caches each client's tool list for a day. Only the contributor gets the writable one.
- Instructions live in `resources/views/instructions`, with `partials/collaborator-rules.blade.php` shared between the four.

**What it will and will not do.** Every change lands as a draft pull request on a branch prefixed `maintainer/`. It cannot run your test suite — CI on the pull request is the gate. Merging, closing an issue, and releasing stay with you.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php

GITHUB_TOKEN=          # a PAT with write access to the repository below
GITHUB_REPO=owner/repo
# GITHUB_BRANCH_PREFIX=maintainer/
# GITHUB_REVIEW_CHANNEL=#code-review
# GITHUB_MCP_TOOLSETS=repos,issues,pull_requests,actions

SLACK_BOT_TOKEN=
SLACK_WEBHOOK_SECRET=
```

Point your Slack app's Event Subscriptions at `https://your-app/converse/github-maintainer/slack`, subscribe to `app_mention`, and invite the bot to the review channel. `composer dev` runs the server and a queue worker; the hourly sweep also needs the scheduler, so run `php artisan schedule:work` beside it (or a cron entry in production).

```bash
composer dev
```

## Tests

```bash
composer test
```

`tests/Unit` covers the wiring — the collaborators, their tool sets, and the schedule — against a faked MCP server. The evals in `tests/Evals` run only when an AI provider key is present.
