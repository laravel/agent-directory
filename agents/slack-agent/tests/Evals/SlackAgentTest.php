<?php

use App\Ai\Agents\SlackAgent;

it('is helpful', function () {
    expect(SlackAgent::class)
        ->prompt('Are you a helpful assistant?')
        ->toBeCorrect(expected: 'Yes');
});
