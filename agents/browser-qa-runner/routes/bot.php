<?php

use App\Ai\Agents\BrowserQaRunnerAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('browser-qa-runner', BrowserQaRunnerAgent::class)
    ->connection('slack')
    ->schedule('Run the nightly smoke test: every flow in flows.md. Post pass or fail per flow. Do not file bug reports.')
    ->in('slack', config('services.qa.channel'))
    ->dailyAt('06:00');
