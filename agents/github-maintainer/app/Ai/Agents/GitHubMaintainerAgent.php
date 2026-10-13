<?php

namespace App\Ai\Agents;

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
use Laravel\Mcp\Facades\Mcp;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(100)]
#[Timeout(600)]
class GitHubMaintainerAgent implements Agent, Conversational, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.github-maintainer', [
            'repository' => config('services.github.repository') ?: 'the repository',
            'branchPrefix' => config('services.github.branch_prefix') ?: 'maintainer/',
        ]);
    }

    /**
     * Get the skills available to the agent: triage, plan, contribute, and audit.
     *
     * @return list<string>
     */
    public function skills(): iterable
    {
        return [resource_path('skills')];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return Mcp::client('github')->tools();
    }
}
