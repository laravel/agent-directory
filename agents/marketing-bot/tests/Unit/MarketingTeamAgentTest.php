<?php

use App\Ai\Agents\DistributionAgent;
use App\Ai\Agents\MarketingTeamAgent;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Skills\Skill;

function skillNames(HasSkills $agent): array
{
    return collect($agent->skills())
        ->flatMap(fn (string $directory) => glob("{$directory}/*/SKILL.md"))
        ->map(fn (string $file) => Skill::fromDirectory(dirname($file))->name)
        ->sort()
        ->values()
        ->all();
}

it('gives the lead only the skills it drafts in Notion', function () {
    expect(skillNames(new MarketingTeamAgent))->toBe(['long-form', 'positioning', 'seo-audit']);
});

it('gives the distribution agent only the channel skills', function () {
    expect(skillNames(new DistributionAgent))->toBe(['email-campaign', 'social-posts']);
});

it('keeps Typefully and Resend away from the lead', function () {
    Http::fake();
    config(['mcp.clients.notion.token' => null, 'mcp.clients.typefully.token' => 'key', 'mcp.clients.resend.token' => 'key']);

    $tools = (new MarketingTeamAgent)->tools();

    expect($tools)->toHaveCount(1)->and($tools[0])->toBeInstanceOf(DistributionAgent::class);
    Http::assertNothingSent();
});

it('keeps Notion away from the distribution agent', function () {
    Http::fake();
    config(['mcp.clients.notion.token' => 'key', 'mcp.clients.typefully.token' => null, 'mcp.clients.resend.token' => null]);

    expect((new DistributionAgent)->tools())->toBe([]);
    Http::assertNothingSent();
});
