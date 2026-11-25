<?php

use App\Ai\Agents\GitHubMaintainerAgent;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Providers\Tools\CodeExecution;
use Laravel\Ai\Skills\Skill;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\Request as ToolRequest;
use Laravel\Converse\Bot;
use Laravel\Converse\BotRegistrar;
use Laravel\Converse\Enums\Emoji;
use Laravel\Converse\Thread;
use Laravel\Converse\ThreadContext;

beforeEach(function () {
    Http::fake(fn (Request $request) => match (true) {
        str_ends_with($request->url(), '/installation') => Http::response(['id' => 42]),
        str_ends_with($request->url(), '/access_tokens') => Http::response(['token' => 'ghs_installation-token']),
        default => Http::response([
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
        ]),
    });
});

function inGithubThread(Closure $callback): mixed
{
    $privateKey = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($privateKey, $pem);

    config([
        'converse.connections.github.app_id' => '123',
        'converse.connections.github.private_key' => $pem,
    ]);

    return app(ThreadContext::class)->for(new Thread('github', 'acme/widgets', '7', bot: 'github-maintainer'), $callback);
}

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

it('gives the maintainer the GitHub tools on a GitHub thread', function () {
    expect(collect(inGithubThread(fn () => (new GitHubMaintainerAgent)->tools())))->not->toBeEmpty();
});

it('has only the sandbox outside a GitHub thread', function () {
    expect([...(new GitHubMaintainerAgent)->tools()])
        ->toHaveCount(1)
        ->{0}->toBeInstanceOf(CodeExecution::class);

    Http::assertNothingSent();
});

it('can run code in a sandbox on a GitHub thread', function () {
    expect(collect(inGithubThread(fn () => (new GitHubMaintainerAgent)->tools())))
        ->first()->toBeInstanceOf(CodeExecution::class);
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
    $tools = collect(inGithubThread(fn () => (new GitHubMaintainerAgent)->tools()));
    $request = new ToolRequest([]);

    expect($tools['get_file_contents']->shouldRequestApproval($request))->toBeNull();
    expect($tools['push_files']->shouldRequestApproval($request))->toBeNull();
    expect($tools['merge_pull_request']->shouldRequestApproval($request))->not->toBeNull();
    expect($tools['delete_file']->shouldRequestApproval($request))->not->toBeNull();
});

it('asks GitHub for only the toolsets the pipeline uses', function () {
    inGithubThread(fn () => (new GitHubMaintainerAgent)->tools());

    Http::assertSent(fn (Request $request) => $request->hasHeader(
        'X-MCP-Toolsets', 'repos,issues,pull_requests,actions'
    ));
});

it('tells the maintainer to react while it works', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('add 👀 to it with `AddReaction`')
        ->toContain('add 🚀 in its place');
});

it('routes a pull request to the audit instead of the pipeline', function () {
    expect((string) (new GitHubMaintainerAgent)->instructions())
        ->toContain('run only the audit skill and stop there');
});

it('maintains the repository it was mentioned in', function () {
    expect((string) inGithubThread(fn () => (new GitHubMaintainerAgent)->instructions()))
        ->toContain('You maintain one repository: acme/widgets.');
});

it('acts on GitHub as the app with a token scoped to the thread repository', function () {
    inGithubThread(fn () => (new GitHubMaintainerAgent)->tools());

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), 'repos/acme/widgets/installation'));
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), 'app/installations/42/access_tokens')
        && $request['repositories'] === ['widgets']);
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.githubcopilot.com/mcp')
        && $request->hasHeader('Authorization', 'Bearer ghs_installation-token'));
});

it('answers mentions on GitHub', function () {
    // The bot's own name is deployment config, so find it by the agent it runs.
    $bot = collect(app(BotRegistrar::class)->bots())
        ->first(fn (Bot $bot) => $bot->agentResolver() === GitHubMaintainerAgent::class);

    expect($bot)->not->toBeNull();
    expect($bot->hasConnection('github'))->toBeTrue();
    expect($bot->subscribesToMentions())->toBeTrue();
});

it('only reacts with emoji GitHub offers', function () {
    $instructions = (string) (new GitHubMaintainerAgent)->instructions();

    preg_match_all('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $instructions, $matches);

    expect($matches[0])->not->toBeEmpty();

    $github = [Emoji::ThumbsUp, Emoji::ThumbsDown, Emoji::Laugh, Emoji::Thinking, Emoji::Heart, Emoji::Party, Emoji::Rocket, Emoji::Eyes];

    foreach (array_unique($matches[0]) as $emoji) {
        expect(Emoji::tryFrom($emoji))->toBeIn($github, "[{$emoji}] is not one of GitHub's reactions, so GitHub will reject it");
    }
});
