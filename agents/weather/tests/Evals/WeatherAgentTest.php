<?php

use App\Ai\Agents\WeatherAgent;

it('looks the weather up instead of answering from memory', function () {
    expect(WeatherAgent::class)
        ->prompt('What is the weather like in Lisbon, Portugal right now?')
        ->toHaveToolCalls(['get_weather' => ['city' => 'Lisbon']])
        ->toSatisfy('States the current conditions and a temperature in Celsius for Lisbon, Portugal.');
});
