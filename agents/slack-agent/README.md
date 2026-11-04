# Slack Agent

A small Slack bot that shows an AI agent and a plain handler class working together.

## What it does

- Replies to mentions and direct messages, and follows the thread after that.
- Runs polls: `/poll Ship on Friday? | Yes | No` posts a card with one button for each option.
- Summarizes a thread in three bullets when you react with :eyes:.
- Answers only the people in `SLACK_ALLOWED_USERS`, with a limit of ten events a minute for each person.
