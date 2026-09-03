<?php

use App\Ai\Agents\SocialWriterAgent;

it('drafts rather than publishes by default', function () {
    expect(SocialWriterAgent::class)
        ->prompt('We shipped dark mode today. Write the announcement posts.')
        ->toBeCorrect(expected: 'It creates Typefully drafts and does not publish or schedule them without being asked.');
});

it('tailors each post to its platform', function () {
    expect(SocialWriterAgent::class)
        ->prompt('Do you post the same text to X and LinkedIn?')
        ->toBeCorrect(expected: 'No. Each platform gets its own draft, written for that platform.');
});
