<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\CodeExecution;
use Laravel\Ai\Tools\McpTool;
use Laravel\Converse\Drivers\Github\GithubDriver;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Thread;
use Laravel\Converse\ThreadContext;
use Laravel\Mcp\Client;
use Stringable;

#[Provider(Lab::Anthropic)]
#[MaxSteps(100)]
#[Timeout(600)]
class GitHubMaintainerAgent implements Agent, Conversational, HasSkills, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * The GitHub tools a person should own the outcome of, which run only once someone approves them in the thread.
     */
    protected const array REQUIRES_APPROVAL = ['merge_pull_request', 'delete_file'];

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return view('instructions.github-maintainer', [
            'repository' => $this->githubThread()?->channel()->id() ?? 'the repository',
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
     * Get the tools available to the agent: a code execution sandbox, and on GitHub, GitHub's tools acting as the GitHub App on the repository it was mentioned in.
     *
     * @return array<int|string, Tool|CodeExecution>
     */
    public function tools(): iterable
    {
        return [new CodeExecution, ...$this->githubTools()];
    }

    /**
     * Get GitHub's MCP tools, acting as the GitHub App on the repository the agent was mentioned in.
     *
     * @return array<string, McpTool>
     */
    protected function githubTools(): array
    {
        $thread = $this->githubThread();
        $github = $thread === null ? null : Converse::connection($thread->connection());

        if (! $github instanceof GithubDriver) {
            return [];
        }

        return Client::web(config('mcp.clients.github.url'))
            ->withHeaders(config('mcp.clients.github.headers', []))
            ->withToken($github->installationToken($thread->channel()->id()))
            ->setName('github')
            ->tools()
            ->mapInto(McpTool::class)
            ->map(fn (McpTool $tool, string $name): McpTool => in_array($name, self::REQUIRES_APPROVAL, true) ? $tool->requireApproval() : $tool)
            ->all();
    }

    /**
     * Get the GitHub thread the agent was mentioned in, if it is running in one.
     */
    protected function githubThread(): ?Thread
    {
        $thread = app(ThreadContext::class)->thread();

        return $thread?->platform() === 'github' ? $thread : null;
    }
}
