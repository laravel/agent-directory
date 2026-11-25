<?php

use App\Ai\Agents\GitHubMaintainerAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('github-maintainer', GitHubMaintainerAgent::class)
    ->connection('github');
