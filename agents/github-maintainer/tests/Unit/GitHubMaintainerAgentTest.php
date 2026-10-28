<?php

use App\Ai\Agents\GitHubMaintainerAgent;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Skills\Skill;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\Request as ToolRequest;
use Laravel\Converse\Bot;
use Laravel\Converse\BotRegistrar;
use Laravel\Converse\Enums\Emoji;

beforeEach(function () {
    config(['mcp.clients.github.token' => 'test-token']);

    Http::fake(fn (Request $request) => Http::response([
        'jsonrpc' => '2.0',
        'id' => $request['id'] ?? 1,
        'result' => match ($request['method'] ?? null) {
            'server/discover' => [
                'supportedVersions' => ['2025-06-18'],
                'capabilities' => ['tools' => new stdClass],
            ],
            'initialize' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => ['tools' => new stdClass],
                'serverInfo' => ['name' => 'github', 'version' => '1.0.0'],
            ],
            'tools/list' => ['tools' => array_map(fn (string $name) => [
                'name' => $name,
                'description' => "GitHub's {$name} tool.",
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass],
            ], ['get_file_contents', 'push_files', 'merge_pull_request', 'delete_file'])],
            default => new stdClass,
        },
    ]));
});

function skill(string $name): string
{
    return Skill::fromDirectory(resource_path("skills/{$name}"))->instructions;
}

it('offers the four pipeline skills', function () {
    $agent = new GitHubMaintainerAgent;

    expect((string) (new LoadSkill([...$agent->skills()]))->description())
        ->toContain('- triage:')
        ->toContain('- plan:')
        ->toContain('- contribute:')
        ->toContain('- audit:');
});

it('gives the maintainer the GitHub tools', function () {
    expect(collect((new GitHubMaintainerAgent)->tools()))->not->toBeEmpty();
});

it('forbids claiming the tests pass', function () {
    expect(skill('contribute'))
        ->toContain('You cannot run the test suite')
        ->toContain('never claim tests pass');
});

it('keeps the audit independent of the work it reviews', function () {
    expect(skill('audit'))
        ->toContain('deliberately not evidence');
});

it('keeps merging with the person', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('It is never merged');
});

it('waits for approval before merging or deleting, and works the branch freely', function () {
    $tools = collect((new GitHubMaintainerAgent)->tools());
    $request = new ToolRequest([]);

    expect($tools['get_file_contents']->shouldRequestApproval($request))->toBeNull();
    expect($tools['push_files']->shouldRequestApproval($request))->toBeNull();
    expect($tools['merge_pull_request']->shouldRequestApproval($request))->not->toBeNull();
    expect($tools['delete_file']->shouldRequestApproval($request))->not->toBeNull();
});

it('asks GitHub for only the toolsets the pipeline uses', function () {
    (new GitHubMaintainerAgent)->tools();

    Http::assertSent(fn (Request $request) => $request->hasHeader(
        'X-MCP-Toolsets', 'repos,issues,pull_requests,actions'
    ));
});

it('tells the maintainer to react while it works', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('add 👀 to it with `CreateReaction`')
        ->toContain('add ✅ in its place');
});

it('routes a pull request link to the audit instead of the pipeline', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('run only the audit skill and stop there');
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
