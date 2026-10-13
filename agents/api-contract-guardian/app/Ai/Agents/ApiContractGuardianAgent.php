<?php

namespace App\Ai\Agents;

use App\Ai\Tools\ProbeEndpointTool;
use App\Ai\Tools\RecordDriftTool;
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
use Laravel\Ai\Providers\Tools\CodeExecution;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Laravel\Ai\Tools\Filesystem\WriteFile;
use Laravel\Mcp\Facades\Mcp;
use Stringable;

#[UseSmartestModel]
#[MaxSteps(60)]
#[Timeout(600)]
class ApiContractGuardianAgent implements Agent, Conversational, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.api-contract-guardian', [
            'hosts' => config('services.contracts.hosts'),
        ]);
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
            new ProbeEndpointTool,
            new RecordDriftTool,
            (new WriteFile)->requireApproval(),
            new CodeExecution,
            ...collect(['postman', 'notion'])
                ->filter(fn (string $client): bool => filled(config("mcp.clients.{$client}.token")))
                ->flatMap(fn (string $client) => Mcp::client($client)->tools()),
        ];
    }
}
