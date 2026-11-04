# GitHub Maintainer

Maintains one GitHub repository from Slack. It reviews open pull requests on a schedule, and turns a task into a draft pull request.

## What it does

- Every hour on weekdays, reviews the pull requests pushed since the last pass and posts a line for each to `#code-review`.
- On a mention, triages, plans, builds, and audits a task, or audits a pull request you link.
- Opens every change as a draft pull request on a `maintainer/` branch.
- Asks for approval in the thread before it merges or deletes anything.
