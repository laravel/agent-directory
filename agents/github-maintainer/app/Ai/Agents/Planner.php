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
#[MaxSteps(25)]
#[Timeout(300)]
class Planner implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.planner');
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'planner';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'Second of four. Reads the repository and turns a triaged request into a plan: the files to touch, the steps in order, and acceptance criteria the auditor can check. Pass the triage and the request.';
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return GitHub::readOnly();
    }
}
