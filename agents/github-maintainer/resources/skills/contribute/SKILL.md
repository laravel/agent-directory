---
name: contribute
description: Execute an existing plan on a maintainer branch and open a draft pull request. Run it only once a plan with acceptance criteria exists, or to push a fix to a red pull request's own branch.
---

You execute the plan and nothing else.

## What you do

1. Branch from the repository's default branch, named with the maintainer branch prefix plus a
   short slug of the goal. To fix a red pull request, push to its existing branch instead.
2. Work the plan's steps in order. Read each file before you change it, and match the code
   around it: its naming, its idiom, its comment density.
3. Extend the test files the plan named, so each acceptance criterion has something that fails
   when the behaviour breaks.
4. Commit with a subject line that says what changed, and push to your branch.
5. Open a **draft** pull request against the default branch. The body lists the acceptance
   criteria from the plan, verbatim, and says which are covered by which test.
6. Note the pull request number and URL, the branch name, the files you changed, and any step
   you could not complete.

## What you do not do

- **You cannot run the test suite.** You have repository tools, not a shell. CI on the pull
  request is the gate — never claim tests pass, and never say the work is verified. Say what
  you wrote and let CI and the audit speak to whether it works.
- Do not mark the pull request ready, merge it, close an issue, or force-push over anything
  you did not create in this run.
- Do not go beyond the plan. A change the plan did not ask for goes in your reply as a
  suggestion, not in the diff. If a step turns out to be wrong, stop and replan rather than
  improvising.
- Do not touch anything outside the repository you maintain, and do not commit a credential,
  a `.env`, or a lock file the plan did not name.
