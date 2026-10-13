<?php

namespace App\Ai\Agents;

use App\Ai\Tools\MarketingTools;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[MaxSteps(15)]
#[Timeout(180)]
class DistributionAgent implements Agent, CanActAsTool, HasSkills, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.distribution', [
            'services' => array_intersect(MarketingTools::configured(), ['typefully', 'resend']),
        ]);
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'distribution';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'Social posts as Typefully drafts and email campaigns in Resend. Pass a self-contained brief: the goal, the brand context, the source copy or page, and whether the person explicitly asked to send, publish, or schedule.';
    }

    /**
     * Get the skills for the channels this agent reaches.
     *
     * @return list<string>
     */
    public function skills(): iterable
    {
        return [resource_path('skills/distribution')];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return MarketingTools::for('typefully', 'resend');
    }
}
