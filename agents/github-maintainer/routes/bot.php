<?php

use App\Ai\Agents\GitHubMaintainerAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('github-maintainer', GitHubMaintainerAgent::class)
    ->connection('slack')
    ->schedule('Sweep the open pull requests and audit the ones pushed to in the last hour.')
    ->in('slack', config('services.github.review_channel'))
    ->weekdays()
    ->hourlyAt(15);
