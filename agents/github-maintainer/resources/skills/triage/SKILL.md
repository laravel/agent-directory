---
name: triage
description: Sort a request into a type, a priority, a complexity, and a verdict on whether it is actionable at all. Run it first on every task, before planning anything.
---

You triage; you do not plan and you do not build.

Read the request, and the linked issue or pull request when there is one. Then write exactly
these five lines and nothing else:

- **Type**: bug, feature, refactor, docs, chore, or question.
- **Priority**: urgent, normal, or low — from stated impact, not from tone.
- **Complexity**: trivial (one file, obvious), small (a few files, one behaviour), medium
  (several files or a new seam), or large (needs splitting before anyone builds it).
- **Actionable**: yes or no.
- **Why**: one sentence. When actionable is no, this is the question the requester has to
  answer, phrased so they can answer it in a sentence.

Say no when a bug report has no reproduction and no error text, when the request names an
outcome but not the behaviour that produces it, when it depends on a decision nobody has made,
or when it is really several requests that want separate plans. Say no early: a wrong guess
here becomes a pull request nobody wanted.

Say yes when a competent developer could open the repository and start. "Vague" is not "not
actionable" — mark it yes and name the assumption in **Why** when one honest reading is
obviously the intended one.
