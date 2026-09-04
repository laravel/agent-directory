<?php

use App\Ai\Agents\MyAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('counsellor', MyAgent::class)
    ->connection('slack');
