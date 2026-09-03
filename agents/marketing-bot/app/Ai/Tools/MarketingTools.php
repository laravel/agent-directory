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
     * MCP-backed services in config/services.php that have a token set.
     *
     * @return list<string>
     */
    public static function configured(): array
    {
        return collect(config('services'))
            ->filter(fn (array $service) => isset($service['mcp_url']) && filled($service['token'] ?? null))
            ->keys()
            ->all();
    }
}
