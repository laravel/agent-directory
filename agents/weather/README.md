# Weather

An example agent built on [Laravel Agent Kit](https://github.com/laravel/agent-kit) that answers weather questions in Slack and Telegram from live [Open-Meteo](https://open-meteo.com) data. No API key, nothing written or spent on your behalf.

## What it does

Ask it about a city — "what's it like in Lisbon?", "will it rain in Austin this week?" — and it geocodes the place, fetches current conditions and up to seven days of forecast, and answers in that city's local timezone. Imperial units for United States cities, metric everywhere else.

## How it is wired

`routes/bot.php` registers one agent on two connections:

```php
Converse::agent('weather', WeatherAgent::class)
    ->connection('slack', 'telegram');
```

- `app/Ai/Agents/WeatherAgent.php` is the agent; its instructions live in `resources/views/instructions/weather.blade.php` and forbid answering from memory.
- `app/Ai/Tools/GetWeather.php` is the only tool. It calls Open-Meteo's geocoding and forecast endpoints, maps WMO weather codes to plain conditions, and returns JSON. An unknown city or an unreachable API comes back as an instruction to say so rather than guess.

## Setup

```bash
composer setup
```

Then fill in `.env`:

```dotenv
OPENAI_API_KEY=        # the default provider in config/ai.php

SLACK_BOT_TOKEN=
SLACK_WEBHOOK_SECRET=

TELEGRAM_BOT_TOKEN=
TELEGRAM_BOT_USERNAME=
TELEGRAM_WEBHOOK_SECRET=
```

Point your Slack app's Event Subscriptions at `https://your-app/converse/weather/slack` and your Telegram webhook at `https://your-app/converse/weather/telegram`. Either connection alone is enough — leave the other's variables blank. Run a queue worker; Converse acknowledges webhooks immediately and does the work on the queue.

```bash
composer dev
```

## Tests

```bash
composer test
```

The agent eval in `tests/Evals` runs only when an AI provider key is present.
