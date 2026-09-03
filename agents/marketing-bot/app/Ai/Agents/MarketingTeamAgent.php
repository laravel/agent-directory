<?php

namespace App\Ai\Agents;

use App\Ai\Tools\MarketingTools;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseSmartestModel;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(25)]
#[Timeout(300)]
class MarketingTeamAgent implements Agent, Conversational, HasTools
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
     * The specialists, plus Notion so the lead can read the Brand Context page.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new ProductMarketer,
            new ContentMarketer,
            new SocialMediaCoordinator,
            new SeoSpecialist,
            new EmailSpecialist,
            ...MarketingTools::for('notion'),
        ];
    }
}
