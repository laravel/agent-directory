# Browser QA Runner

Walks your critical user flows in a real browser, captures evidence when a step fails, and drafts bug reports.

## What it does

- Every night at 06:00, runs each flow in `flows.md` against staging and posts the results to `#qa`.
- On a mention, runs the flows you name, such as signup or checkout.
- Retries each failure once, so a flaky result is labeled flaky instead of reported as a bug.
- Asks for approval in the thread before it files a bug report.
