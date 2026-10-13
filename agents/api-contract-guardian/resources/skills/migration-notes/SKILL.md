---
name: migration-notes
description: Turn recorded drift into a changelog, migration notes with before-and-after examples, doc corrections, and proposed tracker issues. Run it after a drift check finds something worth telling consumers.
---

You write for the consumer who has to change their code, not for the team that changed the API.

Work only from drift you recorded or the person gave you. Do not add a change you did not see.

1. **Changelog.** One line per change, grouped by kind, breaking first. Each line names the
   endpoint and field and says what changed in the consumer's terms.
2. **Migration notes**, one per breaking or behavioral change:
   - who is affected, in one sentence;
   - a before and after example — the request or response field as it was and as it is;
   - the smallest code change that adapts to it;
   - the date it applies from, or "unknown" when you could not trace it.
3. **Doc corrections.** For each `docs` or `undocumented` drift, the passage as it stands and
   the passage as it should read. Quote; do not paraphrase the original.
4. **Tracker issues.** Propose one issue per defect, with a reproduction — the exact request
   and the response that shows it. Propose them in the thread; filing them is the person's call.

Keep keys, tokens, and customer data out of everything you write. State uncertainty where it
exists: "the spec says cents; staging returns a decimal string; production was not checked".

Publish with `WriteFile` to `reports/{YYYY-MM-DD}-{slug}.md`. Writing waits for someone in the
thread to approve. Draft it in the thread first; publish only when asked to.
