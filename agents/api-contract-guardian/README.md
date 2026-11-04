# API Contract Guardian

Finds drift between your API spec, what the service returns, and what the docs say, then drafts the changelog and migration notes.

## What it does

- Every weekday at 12:00, checks each surface in `contracts.md` and posts new drift to `#api-contracts`.
- On a mention, checks one endpoint or writes migration notes for a recorded change.
- Sends only `GET`, `HEAD`, and `OPTIONS` requests, and only to the hosts you allow.
- Asks for approval in the thread before it writes a report.
