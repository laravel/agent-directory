<?php

use App\Ai\Agents\Auditor;
use App\Ai\Agents\Contributor;
use App\Ai\Agents\GitHubMaintainerAgent;
use App\Ai\Agents\Planner;
use App\Ai\Agents\Triager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Converse\Bot;
use Laravel\Converse\BotRegistrar;
use Laravel\Converse\Enums\Emoji;

beforeEach(function () {
    config(['services.github.token' => 'test-token']);

    Http::fake(fn (Request $request) => Http::response([
        'jsonrpc' => '2.0',
        'id' => $request['id'] ?? 1,
        'result' => match ($request['method'] ?? null) {
            'initialize' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => ['tools' => new stdClass],
                'serverInfo' => ['name' => 'github', 'version' => '1.0.0'],
            ],
            'tools/list' => ['tools' => [[
                'name' => 'get_file_contents',
                'description' => 'Read a file from a repository.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass],
            ]]],
            default => new stdClass,
        },
    ]));
});

it('exposes the four collaborators in pipeline order', function () {
    $collaborators = collect((new GitHubMaintainerAgent)->tools())
        ->filter(fn (object $tool) => $tool instanceof CanActAsTool);

    expect($collaborators->map(fn (CanActAsTool $agent) => $agent->name())->values()->all())->toBe([
        'triager',
        'planner',
        'contributor',
        'auditor',
    ]);
});

it('gives the maintainer the GitHub tools alongside the collaborators', function () {
    $tools = collect((new GitHubMaintainerAgent)->tools());

    expect($tools->reject(fn (object $tool) => $tool instanceof CanActAsTool))->not->toBeEmpty();
});

it('gives every collaborator the same GitHub tools', function () {
    $collaborators = collect((new GitHubMaintainerAgent)->tools())
        ->filter(fn (object $tool) => $tool instanceof CanActAsTool);

    $collaborators->each(fn (CanActAsTool $collaborator) => expect(collect($collaborator->tools()))->not->toBeEmpty());
});

it('tells every collaborator it is briefed by the maintainer and cannot see the thread', function () {
    collect((new GitHubMaintainerAgent)->tools())
        ->filter(fn (object $tool) => $tool instanceof CanActAsTool)
        ->each(fn (CanActAsTool $collaborator) => expect((string) $collaborator->instructions())
            ->toContain('You are one collaborator on a repository you help maintain')
            ->toContain('no memory of earlier runs'));
});

it('forbids the contributor from claiming the tests pass', function () {
    expect((string) (new Contributor)->instructions())
        ->toContain('You cannot run the test suite')
        ->toContain('never claim tests pass');
});

it('withholds the contributor\'s reasoning from the auditor', function () {
    expect((string) (new Auditor)->instructions())
        ->toContain('deliberately not given');
});

it('keeps merging with the person', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('It is never merged');
});

it('gives only the contributor tools that can write', function () {
    (new Planner)->tools();
    (new Contributor)->tools();

    $readonly = collect(Http::recorded())
        ->map(fn (array $pair) => $pair[0]->header('X-MCP-Readonly')[0] ?? null)
        ->unique()
        ->values();

    expect($readonly)->toContain('true')->toContain(null);
});

it('fetches each GitHub tool list once and shares it across the collaborators', function () {
    (new Triager)->tools();
    (new Planner)->tools();
    (new Auditor)->tools();
    (new GitHubMaintainerAgent)->tools();

    $listed = collect(Http::recorded())
        ->filter(fn (array $pair) => ($pair[0]->header('X-MCP-Readonly')[0] ?? null) === 'true')
        ->filter(fn (array $pair) => ($pair[0]->data()['method'] ?? null) === 'tools/list');

    expect($listed)->toHaveCount(1);
});

it('asks GitHub for only the toolsets the pipeline uses', function () {
    (new Planner)->tools();

    Http::assertSent(fn (Request $request) => $request->hasHeader(
        'X-MCP-Toolsets', 'repos,issues,pull_requests,actions'
    ));
});

it('tells the maintainer to react while it works', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('add 👀 to it with `CreateReaction`')
        ->toContain('add ✅ in its place');
});

it('routes a pull request link to the auditor instead of the pipeline', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('start at the auditor and stop there');
});

it('registers an hourly sweep of the open pull requests', function () {
    // The bot's own name is deployment config, so find it by the agent it runs.
    $bot = collect(app(BotRegistrar::class)->bots())
        ->first(fn (Bot $bot) => $bot->agentResolver() === GitHubMaintainerAgent::class);

    expect($bot)->not->toBeNull();

    // The schedule's own name is deployment config; assert what it does instead.
    $sweep = collect($bot->schedules());

    expect($sweep)->toHaveCount(1);
    expect($sweep->sole()->prompt())->toContain('open pull requests');
    expect($sweep->sole()->destinations())->not->toBeEmpty();
});

it('tells a scheduled sweep to stay silent when nothing qualifies', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('<converse:nothing-to-report/>')
        ->toContain('A sweep only reads and reports');
});

it('keeps reactions to mentions, where there is a message to react to', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('A scheduled sweep has no message to react to');
});

it('only reacts with emoji Converse can map to a Slack shortcode', function () {
    $instructions = (string) (new GitHubMaintainerAgent)->instructions();

    preg_match_all('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $instructions, $matches);

    expect($matches[0])->not->toBeEmpty();

    foreach (array_unique($matches[0]) as $emoji) {
        expect(Emoji::tryFrom($emoji))->not->toBeNull("[{$emoji}] has no Emoji case, so Slack will reject it");
    }
});
