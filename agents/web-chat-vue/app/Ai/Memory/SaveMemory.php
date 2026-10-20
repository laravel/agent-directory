<?php

namespace App\Ai\Memory;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Approvals\Approval;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class SaveMemory implements Approvable, Tool
{
    use InteractsWithApprovals;

    /**
     * Get the name the model calls the tool by.
     */
    public function name(): string
    {
        return 'save_memory';
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Save a durable fact to the memory shared by everyone you talk to. Saving under an existing name replaces that memory.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        Memory::save($request->string('name')->toString(), $request->string('content')->toString());

        return 'Saved. Tell the user what you saved.';
    }

    /**
     * Ask the user before saving, since everyone shares the memory.
     */
    protected function needsApproval(Request $request): Approval
    {
        return Approval::required('Saved memories are shared with everyone who talks to this assistant.');
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description('A short kebab-case name for the fact, such as "home-city" or "dietary-preferences".')
                ->required(),

            'content' => $schema->string()
                ->description('The fact itself, in one or two sentences.')
                ->required(),
        ];
    }
}
