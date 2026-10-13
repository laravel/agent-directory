<?php

use App\Ai\Agents\CounsellorAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('counsellor', CounsellorAgent::class)
    ->connection('slack');
