<?php

use App\Ai\Agents\MarketingTeamAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('marketing-team', MarketingTeamAgent::class)
    ->connection('slack');
