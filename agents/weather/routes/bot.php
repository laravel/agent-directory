<?php

use App\Ai\Agents\WeatherAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('weather', WeatherAgent::class)
    ->connection('slack', 'telegram');
