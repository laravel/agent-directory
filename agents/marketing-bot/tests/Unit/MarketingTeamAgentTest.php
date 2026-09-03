<?php

use App\Ai\Agents\MarketingTeamAgent;
use Laravel\Ai\Contracts\CanActAsTool;

it('exposes the five specialists as sub-agents', function () {
    $specialists = collect((new MarketingTeamAgent)->tools())
        ->filter(fn (object $tool) => $tool instanceof CanActAsTool);

    expect($specialists->map(fn (CanActAsTool $agent) => $agent->name())->values()->all())->toBe([
        'product_marketer',
        'content_marketer',
        'social_media_coordinator',
        'seo_specialist',
        'email_specialist',
    ]);

    $specialists->each(fn (CanActAsTool $agent) => expect((string) $agent->instructions())
        ->toContain('brief from the marketing lead'));
});
