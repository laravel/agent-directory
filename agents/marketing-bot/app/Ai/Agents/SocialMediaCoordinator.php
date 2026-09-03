<?php

namespace App\Ai\Agents;

use App\Ai\Tools\MarketingTools;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[MaxSteps(15)]
#[Timeout(180)]
class SocialMediaCoordinator implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.social-media-coordinator');
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'social_media_coordinator';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'Short-form posts for X, LinkedIn, Threads, Bluesky, and Mastodon, created as Typefully drafts. Pass a self-contained brief including brand context.';
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return MarketingTools::for('typefully');
    }
}
