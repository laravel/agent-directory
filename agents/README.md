# Agent Examples

Each folder is a complete Laravel application built on [Laravel Agent Kit](https://laravel.com/php/docs/agent-kit). The agent lives in `app/Ai/Agents`, its tools in `app/Ai/Tools`, and `routes/bot.php` connects it to chat.

| Example | What it does | Talks to |
| --- | --- | --- |
| [weather](weather) | Answers weather questions from live Open-Meteo data | Slack, Telegram |
| [counsellor](counsellor) | Asks four models a question and merges their answers into one recommendation | Slack |
| [daily-digest](daily-digest) | Posts a daily digest of what moved in Linear | Slack |
| [social-writer](social-writer) | Drafts social posts in Typefully and manages the queue | Slack |
| [marketing-bot](marketing-bot) | Drafts marketing work in Notion, Typefully, and Resend | Slack |
| [github-maintainer](github-maintainer) | Reviews pull requests and turns issues into draft pull requests | GitHub |
| [api-contract-guardian](api-contract-guardian) | Finds drift between an API spec, its behavior, and its docs | Slack |
| [browser-qa-runner](browser-qa-runner) | Walks user flows in a real browser and drafts bug reports | Slack |
| [slack-agent](slack-agent) | Shows an agent and a handler together: chat, polls, summaries | Slack |
| [web-chat-api](web-chat-api) | Serves an agent as a JSON and streaming API | HTTP |
| [web-chat-react](web-chat-react) | A chat UI for an agent, built with React and Inertia | Browser |
| [web-chat-vue](web-chat-vue) | A chat UI for an agent, built with Vue and Inertia | Browser |
