<?php

use App\Ai\Agents\SocialWriterAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('social-writer', SocialWriterAgent::class)
    ->connection('slack');
