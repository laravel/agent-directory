<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class ProbeEndpointTool implements Tool
{
    /**
     * Methods that cannot change anything on the server.
     *
     * @var list<string>
     */
    protected const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Call an API endpoint to observe its real behavior: the status, headers, and body it actually returns. Only safe methods, and only on the configured API hosts.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $method = $request->string('method', 'GET')->upper()->toString();
        $url = $request->string('url')->toString();
        $host = parse_url($url, PHP_URL_HOST);

        if (! in_array($method, static::SAFE_METHODS, true)) {
            return "Refused: {$method} can change state. Only GET, HEAD, and OPTIONS are allowed.";
        }

        if (! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            || ! in_array($host, config('services.contracts.hosts'), true)) {
            return "Refused: [{$host}] is not one of the configured API hosts (API_CONTRACT_HOSTS).";
        }

        try {
            $response = Http::withoutRedirecting()
                ->timeout(15)
                ->when(config('services.contracts.token'), fn ($http, string $token) => $http->withToken($token))
                ->send($method, $url);
        } catch (ConnectionException $e) {
            return "The request failed before a response arrived: {$e->getMessage()}";
        }

        return json_encode([
            'status' => $response->status(),
            'headers' => collect($response->headers())
                ->except(['Set-Cookie', 'set-cookie'])
                ->map(fn (array $values): string => implode(', ', $values)),
            'body' => Str::limit($response->body(), 20_000),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'method' => $schema->string()->enum(static::SAFE_METHODS)->required(),
            'url' => $schema->string()->description('The full URL, including the query string.')->required(),
        ];
    }
}
