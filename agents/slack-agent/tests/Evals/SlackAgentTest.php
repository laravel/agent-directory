<?php

use App\Ai\Agents\SlackAgent;

it('is helpful', function () {
    expect(SlackAgent::class)
        ->prompt('Are you a helpful assistant?')
        ->toBeCorrect(expected: 'Yes');
});

it('runs code rather than guessing a calculation', function () {
    expect(SlackAgent::class)
        ->prompt('What is the sum of the first 1000 prime numbers?')
        ->toBeCorrect(expected: '3682913');
});
