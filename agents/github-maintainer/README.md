# GitHub Maintainer

A Slack agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that maintains one GitHub repository: it sweeps the open pull requests on a schedule and reviews them in the channel, or you mention it with a task and it plans, builds, and audits the fix.

## What it does

**On a schedule.** Every hour on weekdays it sweeps the open pull requests, audits the ones pushed to since the last pass, and posts one summary line per pull request to `#code-review` — skipping drafts and anything unchanged. A sweep only reads and reports: it comments on nothing, and it stays silent when nothing moved.

**On a mention.** What you paste decides where it starts:

- a task or an issue link → the whole pipeline;
- a pull request link → straight to the audit, rather than building the same work twice;
- a red pull request → audit first, then push a fix to that same branch;
- a question about the repository → answered directly from the GitHub tools.

It reacts 👀 on your message while it works and swaps it for ✅ when it is done — and takes 👀 off even when it stops early, so a message still wearing one means it is still working.

One agent does the work, loading a Laravel AI skill for each step:

| Skill | Does |
| --- | --- |
| `triage` | Type, priority, complexity, and whether the request is actionable at all |
| `plan` | Reads the repository and returns a plan with acceptance criteria |
| `contribute` | Works the plan on a branch and opens a draft pull request |
| `audit` | Judges only the diff, CI, and the criteria — never the agent's own account of the work |

A request triage finds unactionable stops there and comes back as a question. What each run learns goes into the repository's `AGENT.md`.

## How it is wired

`config/mcp.php` defines the `github` MCP client, and `routes/bot.php` registers the agent and its schedule:

```php
Converse::agent('github-maintainer', GitHubMaintainerAgent::class)
    ->connection('slack')
    ->schedule('Sweep the open pull requests and audit the ones pushed to in the last hour.')
    ->in('slack', config('services.github.review_channel'))
    ->weekdays()
    ->hourlyAt(15);
```

- `app/Ai/Agents/GitHubMaintainerAgent.php` is the maintainer. It implements `HasSkills`, and its tools come from `Mcp::client('github')->tools()`, with `merge_pull_request` and `delete_file` held for approval.
- Each skill is a `SKILL.md` in `resources/skills`, loaded only when the agent reaches that step; the routing lives in `resources/views/instructions/github-maintainer.blade.php`.

**What it will and will not do.** Every change lands as a draft pull request on a branch prefixed `maintainer/`. It cannot run your test suite — CI on the pull request is the gate. Merging, closing an issue, and releasing stay with you: should it ever reach for the merge or delete tools, it posts an approval card in the thread and waits for the person who asked.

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
```

Then, connect Slack. The bot is already registered on the `slack` connection in `routes/bot.php`, so run the `converse:setup` Artisan command:

```bash
php artisan converse:setup slack
```

The command walks you through creating the Slack App, writes its credentials to your `.env` file, and points the Slack App at `/converse/github-maintainer/slack`. It asks for your application's public HTTPS URL: your deployed domain or, while developing, a tunnel such as [Expose](https://expose.dev), [ngrok](https://ngrok.com), or [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/) in front of `composer dev`. Once you deploy, add the variables the command wrote to your environment and run the command again with the deployed URL. You should also run it again whenever the URL changes.

Invite the bot to the review channel. `composer dev` runs the server and a queue worker; the hourly sweep also needs the scheduler, so run `php artisan schedule:work` beside it (or a cron entry in production).

```bash
composer dev
```

## Tests

```bash
composer test
```

`tests/Unit` covers the wiring — the skills, the GitHub tools, and the schedule — against a faked MCP server. The evals in `tests/Evals` run only when an AI provider key is present.
