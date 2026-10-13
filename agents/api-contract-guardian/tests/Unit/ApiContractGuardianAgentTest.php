<?php

use App\Ai\Agents\ApiContractGuardianAgent;
use App\Ai\Tools\ProbeEndpointTool;
use App\Ai\Tools\RecordDriftTool;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Tools\Filesystem\WriteFile;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\Request;
use Laravel\Converse\Bot;
use Laravel\Converse\BotRegistrar;

it('offers the drift-check and migration-notes skills', function () {
    $tool = new LoadSkill([...(new ApiContractGuardianAgent)->skills()]);

    expect((string) $tool->description())
        ->toContain('- drift-check:')
        ->toContain('- migration-notes:');

    expect($tool->handle(new Request(['name' => 'drift-check', 'path' => 'contracts.md'])))
        ->toContain('# Watched contracts');
});

it('skips Postman and Notion until they have a token', function () {
    config(['mcp.clients.postman.token' => null, 'mcp.clients.notion.token' => null]);
    Http::fake();

    $tools = collect((new ApiContractGuardianAgent)->tools())->map(fn (object $tool) => $tool::class);

    expect($tools->all())->toContain(ProbeEndpointTool::class, RecordDriftTool::class, WriteFile::class);
    expect($tools)->toHaveCount(4);
    Http::assertNothingSent();
});

it('makes publishing wait for approval', function () {
    $write = collect((new ApiContractGuardianAgent)->tools())->whereInstanceOf(WriteFile::class)->sole();

    expect($write->shouldRequestApproval(new Request(['path' => 'reports/2026-10-13-invoices-v2.md', 'contents' => '# Drift'])))->not->toBeNull();
});

it('records a drift once and recognises it the next time', function () {
    Storage::fake();

    $drift = new Request([
        'surface' => 'GET /v2/invoices total',
        'kind' => 'breaking',
        'summary' => 'Spec says integer cents; staging returns a decimal string.',
        'evidence' => '"total": "12.50"',
    ]);

    expect((new RecordDriftTool)->handle($drift))->toStartWith('Recorded. New drift');
    expect((new RecordDriftTool)->handle($drift))->toStartWith('Already recorded');
    expect(Storage::json(RecordDriftTool::LEDGER))->toHaveCount(1);
});

it('probes only safe methods on the configured hosts', function () {
    config(['services.contracts.hosts' => ['api.staging.test'], 'services.contracts.token' => 'test-token']);
    Http::fake(['api.staging.test/*' => Http::response(['total' => '12.50'], 200, ['Set-Cookie' => 'secret'])]);

    $probe = new ProbeEndpointTool;

    expect($probe->handle(new Request(['method' => 'DELETE', 'url' => 'https://api.staging.test/v2/invoices/1'])))
        ->toStartWith('Refused');
    expect($probe->handle(new Request(['method' => 'GET', 'url' => 'http://169.254.169.254/latest/meta-data'])))
        ->toStartWith('Refused');

    $result = $probe->handle(new Request(['method' => 'GET', 'url' => 'https://api.staging.test/v2/invoices']));

    expect($result)->toContain('"status": 200')->toContain('12.50')->not->toContain('secret');
    Http::assertSentCount(1);
    Http::assertSent(fn (HttpRequest $request) => $request->hasHeader('Authorization', 'Bearer test-token'));
});

it('registers a weekday drift check that never publishes', function () {
    $bot = collect(app(BotRegistrar::class)->bots())
        ->first(fn (Bot $bot) => $bot->agentResolver() === ApiContractGuardianAgent::class);

    $check = collect($bot->schedules())->sole();

    expect($check->prompt())->toContain('contracts.md')->toContain('Do not publish');
    expect($check->destinations())->not->toBeEmpty();
});

it('keeps a quiet check silent and the schedule away from publishing', function () {
    expect((string) (new ApiContractGuardianAgent)->instructions())
        ->toContain('<converse:nothing-to-report/>')
        ->toContain('It never calls `WriteFile`');
});
