<?php

use App\Ai\Agents\BrowserQaRunnerAgent;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Ai\Tools\Filesystem\WriteFile;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\McpTool;
use Laravel\Ai\Tools\Request;
use Laravel\Converse\Bot;
use Laravel\Converse\BotRegistrar;

beforeEach(function () {
    config([
        'mcp.clients.browser-use' => ['url' => 'https://browser-use.test/mcp', 'headers' => ['x-browser-use-api-key' => 'test-key']],
        'services.qa' => ['base_url' => 'https://staging.test', 'email' => 'qa@example.com', 'password' => 'hunter2', 'channel' => '#qa'],
    ]);

    Http::fake(fn (HttpRequest $request) => str_contains($request->url(), 'linear') && ! $request->hasHeader('Authorization')
        ? Http::response(status: 401)
        : Http::response([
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
                    'serverInfo' => ['name' => 'fake', 'version' => '1.0.0'],
                ],
                'tools/list' => ['tools' => collect(str_contains($request->url(), 'linear')
                    ? ['list_issues' => true, 'get_issue' => true, 'save_issue' => false, 'delete_comment' => false]
                    : ['run_browser_task' => false, 'get_browser_session' => true])
                    ->map(fn (bool $readOnly, string $name) => ['name' => $name, 'description' => $name, 'inputSchema' => ['type' => 'object', 'properties' => new stdClass], 'annotations' => ['readOnlyHint' => $readOnly]])
                    ->values()
                    ->all()],
                default => new stdClass,
            },
        ]));
});

function linearTools(): Collection
{
    return collect((new BrowserQaRunnerAgent)->tools())
        ->whereInstanceOf(McpTool::class)
        ->keyBy(fn (McpTool $tool) => Str::after($tool->name(), 'mcp_tools_'));
}

it('offers the run-flows and bug-report skills', function () {
    $tool = new LoadSkill([...(new BrowserQaRunnerAgent)->skills()]);

    expect((string) $tool->description())
        ->toContain('- run-flows:')
        ->toContain('- bug-report:');

    expect($tool->handle(new Request(['name' => 'run-flows', 'path' => 'flows.md'])))
        ->toContain('# Standing flows');
});

it('drives the browser over Browser Use and skips Linear without a token', function () {
    $tools = collect((new BrowserQaRunnerAgent)->tools());

    expect($tools->keys()->all())->toBe([0, 1, 2, 'run_browser_task', 'get_browser_session']);
    Http::assertSent(fn (HttpRequest $request) => $request->hasHeader('x-browser-use-api-key', 'test-key'));
});

it('lets Linear reads run and makes every other Linear tool wait for approval', function () {
    config(['mcp.clients.linear' => ['url' => 'https://linear.test/mcp', 'token' => 'test-token']]);

    $tools = linearTools();
    $request = new Request([]);

    expect($tools->keys()->all())->toBe(['list_issues', 'get_issue', 'save_issue', 'delete_comment']);
    expect($tools['list_issues']->shouldRequestApproval($request))->toBeNull();
    expect($tools['get_issue']->shouldRequestApproval($request))->toBeNull();
    expect($tools['save_issue']->shouldRequestApproval($request))->not->toBeNull();
    expect($tools['delete_comment']->shouldRequestApproval($request))->not->toBeNull();
});

it('reads past bug reports freely and makes filing one wait for approval', function () {
    $tools = collect((new BrowserQaRunnerAgent)->tools())->take(3);
    $request = new Request(['path' => 'bugs/checkout-pay-stays-disabled.md', 'contents' => '# Bug']);

    expect($tools->map(fn (object $tool) => class_basename($tool))->all())->toBe(['ListFiles', 'ReadFile', 'WriteFile']);
    expect($tools[0]->shouldRequestApproval($request))->toBeNull();
    expect($tools[1]->shouldRequestApproval($request))->toBeNull();
    expect($tools[2])->toBeInstanceOf(WriteFile::class);
    expect($tools[2]->shouldRequestApproval($request))->not->toBeNull();
});

it('tells the runner where to test and keeps the password out of messages', function () {
    expect((string) (new BrowserQaRunnerAgent)->instructions())
        ->toContain('https://staging.test')
        ->toContain('never repeat it in a message');
});

it('registers a nightly smoke run that never files bugs', function () {
    $bot = collect(app(BotRegistrar::class)->bots())
        ->first(fn (Bot $bot) => $bot->agentResolver() === BrowserQaRunnerAgent::class);

    $smoke = collect($bot->schedules())->sole();

    expect($smoke->prompt())->toContain('flows.md')->toContain('Do not file');
    expect($smoke->destinations())->not->toBeEmpty();
    expect((string) (new BrowserQaRunnerAgent)->instructions())->toContain('It never calls `WriteFile`');
});
