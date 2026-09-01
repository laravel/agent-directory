<?php

use App\Ai\Agents\MyAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('weather', MyAgent::class)
    ->connection('slack', 'telegram');
