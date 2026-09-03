<?php

namespace App\Ai\Agents;

use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseSmartestModel;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Mcp\Facades\Mcp;
use Stringable;
use Throwable;

#[UseSmartestModel]
#[MaxSteps(20)]
#[Timeout(240)]
class SocialWriterAgent implements Agent, Conversational, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.social-writer', [
            'accounts' => static::accounts(),
        ]);
    }

    /**
     * Typefully, for drafting and queueing.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return Mcp::client('typefully')->tools();
    }

    /**
     * The Typefully accounts this API key can reach, as social set id => username.
     *
     * Every draft and queue call is scoped to one of these, so they are resolved
     * here and named in the instructions rather than left for the agent to look
     * up on its own.
     *
     * @return array<int, string>
     */
    protected static function accounts(): array
    {
        return Cache::remember('typefully.social-sets', now()->addHour(), function (): array {
            try {
                $result = Mcp::client('typefully')->callTool('list_social_sets');
            } catch (Throwable) {
                return [];
            }

            return collect($result->structuredContent['results'] ?? [])
                ->pluck('username', 'id')
                ->all();
        });
    }
}
