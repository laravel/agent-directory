<?php

use App\Ai\Agents\DailyDigestAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('daily-digest', DailyDigestAgent::class)
    ->connection('slack')
    ->schedule('Post the daily digest for the last day. Cover the ten Linear projects with the most recent activity, skipping any that did not move.')
    ->in('slack', '#feedback')
    ->dailyAt('09:00');
