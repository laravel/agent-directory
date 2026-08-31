<?php

namespace App\Ai\Agents;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\RemembersConversations as RemembersConversationsContract;
use Laravel\Ai\Promptable;
use Laravel\Mcp\Facades\Mcp;
use Stringable;

class DailyDigestAgent implements Agent, Conversational, HasTools, RemembersConversationsContract
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.daily-digest');
    }

    /**
     * Get the tools available to the agent.
     */
    public function tools(): iterable
    {
        return [
            ...Cache::remember(
                'linear-mcp-tools',
                now()->addDay(),
                fn (): Collection => Mcp::client('linear')->tools(),
            ),
        ];
    }
}
