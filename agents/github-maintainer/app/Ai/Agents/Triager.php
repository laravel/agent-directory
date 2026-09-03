<?php

namespace App\Ai\Agents;

use App\Ai\Tools\GitHub;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseCheapestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[UseCheapestModel]
#[MaxSteps(10)]
#[Timeout(120)]
class Triager implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.triager');
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'triager';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): string
    {
        return 'First of four. Triages a request into a type, a priority, a complexity, and a verdict on whether it is actionable at all. Run it first, on every request. Pass a self-contained brief.';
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
