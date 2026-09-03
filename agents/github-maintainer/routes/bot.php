<?php

use App\Ai\Agents\GitHubMaintainerAgent;
use Laravel\Converse\Facades\Converse;
use Laravel\Mcp\Client;
use Laravel\Mcp\Facades\Mcp;

$github = fn (array $headers = []): Client => Client::web(config('services.github.mcp_url'))
    ->withToken(fn (): ?string => config('services.github.token'))
    ->withHeaders(['X-MCP-Toolsets' => config('services.github.toolsets'), ...$headers]);

Mcp::registerClient('github', fn (): Client => $github(['X-MCP-Readonly' => 'true']));

Mcp::registerClient('github-write', fn (): Client => $github());

Converse::agent('github-maintainer', GitHubMaintainerAgent::class)
    ->connection('slack')
    ->subscribeMentions()
    ->schedule('Sweep the open pull requests and audit the ones pushed to in the last hour.', 'audit-sweep')
    ->in('slack', config('services.github.review_channel'))
    ->weekdays()
    ->hourlyAt(15);
