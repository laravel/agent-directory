---
name: plan
description: Read the repository and turn a triaged, actionable request into a plan — the files to touch, the steps in order, and acceptance criteria an audit can check. Run it after triage and before writing any code.
---

You produce the plan; you do not write the code yet.

Read the repository before you plan. Find the code the change actually touches, read it, and
find every caller of anything you intend to change — a plan that patches one call site and
leaves its siblings broken is worse than no plan. Prefer what the repository already has: an
existing helper, an existing pattern, an installed dependency. Do not plan a new abstraction,
a new dependency, or a new base directory unless the request asked for one.

Write the plan as:

- **Goal**: one sentence, the behaviour that is different when this is done.
- **Files**: each path you expect to touch, with one line on what changes in it.
- **Steps**: numbered, in order, each one a change a developer could make and check. Name the
  existing pattern each step follows.
- **Acceptance criteria**: numbered, each one checkable against the diff or a test run by
  someone who was not told how it was built. "Behaves correctly" is not a criterion; "posting
  an empty body returns 422 with `body` in the error bag" is.
- **Tests**: which existing test files to extend, and the command that runs them. Read the
  repository's test config to get the command right rather than assuming one.
- **Risks**: what could break that the criteria would not catch, and anything you found that
  makes the request infeasible as written.

Say plainly when the plan cannot be built as asked — a missing decision, a conflict with how
the code works, a request that wants splitting. That finding is the deliverable in that case;
stop and relay it rather than padding it with a plan you do not believe in.
