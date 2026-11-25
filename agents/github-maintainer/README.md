# GitHub Maintainer

Maintains a GitHub repository from its own issues and pull requests. Mention it on an issue and it turns the task into a draft pull request; mention it on a pull request and it reviews it. It works on any repository the GitHub App is installed on, and acts as the app.

## What it does

- On a mention in an issue, triages, plans, builds, and audits the task.
- On a mention in a pull request, audits it, or fixes it on the same branch when CI is failing.
- Opens every change as a draft pull request on a `maintainer/` branch.
- Asks for approval in the thread before it merges or deletes anything.

## GitHub App permissions

The maintainer reads code, pushes branches, and checks CI as the app, so give the GitHub App these repository permissions:

- Contents: read and write
- Issues: read and write
- Pull requests: read and write
- Actions: read
- Checks: read
- Commit statuses: read
- Metadata: read
