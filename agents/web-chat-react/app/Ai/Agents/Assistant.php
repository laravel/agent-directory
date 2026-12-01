<?php

namespace App\Ai\Agents;

use App\Ai\Memory\DeleteMemory;
use App\Ai\Memory\ListMemories;
use App\Ai\Memory\SaveMemory;
use App\Ai\Tools\GetWeather;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Laravel\Ai\Providers\Tools\WebSearch;
use Stringable;

class Assistant implements Agent, Conversational, HasProviderOptions, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.assistant');
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new GetWeather,
            new WebSearch,
            new SaveMemory,
            new ListMemories,
            new DeleteMemory,
        ];
    }

    /**
     * Get the skills available to the agent.
     *
     * @return list<string>
     */
    public function skills(): iterable
    {
        return [resource_path('skills')];
    }

    /**
     * Provider Options
     *
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return match ($provider) {
            Lab::Anthropic => [
                'thinking' => ['type' => 'enabled', 'budget_tokens' => 4096],
            ],
            Lab::LaravelCloud => [],
            default => [
                'reasoning' => ['effort' => 'high', 'summary' => 'auto'],
            ],
        };
    }
}
