<?php

namespace App\Ai\Agents;

use App\Ai\Tools\MarketingTools;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseSmartestModel;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(50)]
#[Timeout(300)]
class MarketingTeamAgent implements Agent, Conversational, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.marketing-team', [
            'services' => MarketingTools::configured(),
        ]);
    }

    /**
     * Get the skills for the work the lead drafts in Notion itself.
     *
     * @return list<string>
     */
    public function skills(): iterable
    {
        return [resource_path('skills/marketing-team')];
    }

    /**
     * The distribution agent, plus Notion for Brand Context and the lead's own drafts.
     *
     * @return list<Agent|Tool>
     */
    public function tools(): iterable
    {
        return [
            new DistributionAgent,
            ...MarketingTools::for('notion'),
        ];
    }
}
