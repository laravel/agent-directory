# Counsellor

Puts your question to four models in Slack, then merges their answers into one recommendation.

## What it does

- Asks OpenAI, Anthropic, Gemini, and xAI the same question, in parallel and independently.
- Gives its own recommendation, scores how closely each model agreed, and lists real dissent.
- Reports a model that has no key or fails, rather than dropping it.
- Reads only your question. It writes nothing back.
