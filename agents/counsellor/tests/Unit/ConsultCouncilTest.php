<?php

use App\Ai\Tools\ConsultCouncil;
use Laravel\Ai\Ai;
use Laravel\Ai\AnonymousAgent;
use Laravel\Ai\Tools\Request;

beforeEach(fn () => config(['concurrency.default' => 'sync']));

it('returns every member answer under its own provider', function () {
    Ai::fakeAgent(AnonymousAgent::class, [
        'From OpenAI.',
        'From Anthropic.',
        'From Gemini.',
        'From xAI.',
    ]);

    $result = json_decode((new ConsultCouncil)->handle(new Request(['question' => ' Should I rewrite it? '])), true);

    expect($result['question'])->toBe('Should I rewrite it?')
        ->and($result['answers'])->toBe([
            'openai' => 'From OpenAI.',
            'anthropic' => 'From Anthropic.',
            'gemini' => 'From Gemini.',
            'xai' => 'From xAI.',
        ]);
});

it('reports a member that fails instead of losing the whole sitting', function () {
    Ai::fakeAgent(AnonymousAgent::class, [
        'From OpenAI.',
        fn () => throw new RuntimeException('rate limited'),
        'From Gemini.',
        'From xAI.',
    ]);

    $result = json_decode((new ConsultCouncil)->handle(new Request(['question' => 'Should I rewrite it?'])), true);

    expect($result['answers']['anthropic'])->toContain('rate limited')
        ->and($result['answers']['openai'])->toBe('From OpenAI.');
});
