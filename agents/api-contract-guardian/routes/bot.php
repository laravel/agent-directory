<?php

use App\Ai\Agents\ApiContractGuardianAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('api-contract-guardian', ApiContractGuardianAgent::class)
    ->connection('slack')
    ->schedule('Run the daily drift check on every surface in contracts.md. Record what drifted and post the new drift. Do not publish a report.')
    ->in('slack', config('services.contracts.channel'))
    ->weekdays()
    ->dailyAt('12:00');
