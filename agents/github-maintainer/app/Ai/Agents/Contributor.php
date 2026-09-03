<?php

namespace App\Ai\Agents;

use App\Ai\Tools\GitHub;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseSmartestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(40)]
#[Timeout(600)]
class Contributor implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.contributor', [
            'repository' => config('services.github.repository') ?: 'the repository',
            'branchPrefix' => config('services.github.branch_prefix') ?: 'maintainer/',
        ]);
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'contributor';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'Third of four. Executes the planner\'s plan on a maintainer branch and opens a draft pull request. It cannot run the test suite; CI on the pull request is the gate. Pass the plan verbatim.';
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return GitHub::writable();
    }
}
