<?php

namespace App\Ai\Memory;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class DeleteMemory implements Tool
{
    /**
     * Get the name the model calls the tool by.
     */
    public function name(): string
    {
        return 'delete_memory';
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Delete a saved memory by name, when the user asks you to forget it or it is no longer true.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $name = $request->string('name')->toString();

        return Memory::forget($name)
            ? "Deleted the memory [{$name}]. Tell the user it is forgotten."
            : "There is no memory named [{$name}]. Call list_memories to see the saved names.";
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description('The name of the memory to delete.')
                ->required(),
        ];
    }
}
