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
class Auditor implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.auditor');
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'auditor';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'Last of four. Reads the pull request diff and the CI result and returns an evidence-backed verdict against the acceptance criteria. Pass the pull request number and the criteria only, never the contributor\'s reasoning.';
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
