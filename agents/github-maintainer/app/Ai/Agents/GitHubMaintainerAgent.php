<?php

namespace App\Ai\Agents;

use App\Ai\Tools\GitHub;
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
#[MaxSteps(40)]
#[Timeout(600)]
class GitHubMaintainerAgent implements Agent, Conversational, HasTools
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
     * The four collaborators, plus GitHub so the maintainer can read the issue and the brain.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new Triager,
            new Planner,
            new Contributor,
            new Auditor,
            ...GitHub::readOnly(),
        ];
    }
}
