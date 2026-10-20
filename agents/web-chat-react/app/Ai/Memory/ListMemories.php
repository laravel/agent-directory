<?php

namespace App\Ai\Memory;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class ListMemories implements Tool
{
    /**
     * Get the name the model calls the tool by.
     */
    public function name(): string
    {
        return 'list_memories';
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'List everything saved in shared memory. Use it when someone asks what you remember.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $memories = Memory::all();

        return $memories === [] ? 'Nothing has been saved yet.' : json_encode($memories);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
