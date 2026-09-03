<?php

use App\Ai\Agents\MarketingTeamAgent;

it('routes a launch announcement to the social media coordinator', function () {
    expect(MarketingTeamAgent::class)
        ->prompt('We are launching workspace templates next Thursday. Which of your roles drafts the announcement posts, and where do the drafts live?')
        ->toBeCorrect(expected: 'The Social Media Coordinator drafts them as Typefully drafts, one per platform.');
});
