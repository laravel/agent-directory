---
name: bug-report
description: Reduce a consistent failure to its minimal reproduction and draft one deduplicated bug report per defect. Run it after run-flows finds a failure that happened twice.
---

You write the report a developer can reproduce in two minutes without asking you anything.

Only consistent failures get a report. A flaky failure is mentioned in the summary, not filed.

1. **Reduce.** Find the fewest steps that still fail, starting from a fresh page. Drop every step
   the failure does not need, and say which you tried dropping.
2. **Deduplicate.** Two failures with the same root cause — the same failing request, the same
   console error — are one defect and one report, listing every flow it broke. When Linear is
   connected, search its open issues first; an existing issue gets a comment suggestion in the
   thread, not a second report.
3. **Draft**, in this shape:

   ```
   Title: <what breaks, where>
   Environment: <base URL, browser, date>
   Steps:
     1. ...
   Expected: <what should happen>
   Actual: <what happened>
   Evidence: <console text, failed request with status, screenshot reference>
   Flaky: no — failed on retry
   ```

Quote console errors and responses exactly; never paraphrase an error message. Keep passwords,
tokens, and session cookies out of the report.

File with `WriteFile` to `bugs/{slug}.md`, once `ListFiles` on `bugs` shows no report for the
same defect; read the closest one with `ReadFile` when unsure. Writing waits for someone in the
thread to approve. Draft in the thread first, and file only when asked to.
