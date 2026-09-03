<?php

namespace App\Ai\Tools;

use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Contracts\Tool;
use Laravel\Mcp\Facades\Mcp;

class GitHub
{
    /**
     * Read-only GitHub tools, for the three collaborators that only look.
     *
     * @return list<Tool>
     */
    public static function readOnly(): array
    {
        return static::tools('github');
    }

    /**
     * GitHub tools that can also branch, push, and open pull requests.
     *
     * @return list<Tool>
     */
    public static function writable(): array
    {
        return static::tools('github-write');
    }

    /**
     * Fetch a client's tool list once and let every collaborator share it.
     *
     * Safe to cache only because both clients are registered by name: an inline
     * client would serialise its token into the cache store.
     *
     * @return list<Tool>
     */
    protected static function tools(string $client): array
    {
        return Cache::remember(
            "mcp-tools:{$client}:".config('services.github.toolsets'),
            now()->addDay(),
            fn (): array => Mcp::client($client)->tools()->values()->all(),
        );
    }
}
