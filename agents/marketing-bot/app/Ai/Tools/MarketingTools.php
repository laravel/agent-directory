<?php

namespace App\Ai\Tools;

use Laravel\Ai\Contracts\Tool;
use Laravel\Mcp\Facades\Mcp;

class MarketingTools
{
    /**
     * MCP tools for the given services, skipping any service without a token.
     *
     * @return list<Tool>
     */
    public static function for(string ...$services): array
    {
        return collect($services)
            ->intersect(static::configured())
            ->flatMap(fn (string $service) => Mcp::client($service)->tools())
            ->values()
            ->all();
    }

    /**
     * MCP clients in config/mcp.php that have a token set.
     *
     * @return list<string>
     */
    public static function configured(): array
    {
        return collect(config('mcp.clients'))
            ->filter(fn (array $client) => filled($client['token'] ?? null))
            ->keys()
            ->all();
    }
}
