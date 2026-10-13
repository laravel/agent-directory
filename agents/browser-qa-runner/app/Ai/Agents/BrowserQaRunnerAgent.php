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
use Laravel\Ai\Providers\Tools\ProviderTool;
use Laravel\Ai\Tools\Filesystem\ListFiles;
use Laravel\Ai\Tools\Filesystem\ReadFile;
use Laravel\Ai\Tools\Filesystem\WriteFile;
use Laravel\Ai\Tools\McpTool;
use Laravel\Mcp\Facades\Mcp;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(100)]
#[Timeout(900)]
class BrowserQaRunnerAgent implements Agent, Conversational, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.browser-qa-runner', config('services.qa'));
    }

    /**
     * Get the skills available to the agent.
     */
    public function skills(): iterable
    {
        return [resource_path('skills')];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new ListFiles,
            new ReadFile,
            (new WriteFile)->requireApproval(),
            ...Mcp::client('browser-use')->tools(),
            ...Mcp::client('linear')->tools(default: [])
                ->mapInto(McpTool::class)
                ->map(fn (McpTool $tool): McpTool => ($tool->annotations()['readOnlyHint'] ?? false) ? $tool : $tool->requireApproval()),
        ];
    }
}
