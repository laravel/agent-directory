<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Concurrency;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Tools\Request;
use Throwable;

use function Laravel\Ai\agent;

class ConsultCouncil implements Tool
{
    /**
     * The providers that sit on the council, each answering on its own default model.
     *
     * @var list<Lab>
     */
    protected const MEMBERS = [Lab::OpenAI, Lab::Anthropic, Lab::Gemini, Lab::xAI];

    /**
     * The instructions every member of the council answers under.
     */
    protected const INSTRUCTIONS = <<<'TEXT'
    You are one member of a council of AI models. The others are answering the same question
    right now, independently, and a chairman will weigh your answer against theirs.

    Answer in at most 150 words. Commit to a position, give the one or two reasons that
    actually drive it, and name the strongest case against it. Say plainly when you are
    unsure, or when the question is missing something you would need to answer it well.
    You are being read by the chairman, not by the person who asked, so skip the pleasantries.
    TEXT;

    /**
     * Get the name the model calls the tool by.
     */
    public function name(): string
    {
        return 'consult_council';
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Put a question to the council. Every member answers it independently and in parallel, and their answers come back to you verbatim.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $question = $request->string('question')->trim()->toString();
        $instructions = static::INSTRUCTIONS;

        $sitting = [];

        foreach (static::MEMBERS as $provider) {
            $sitting[$provider->value] = static function () use ($instructions, $question, $provider): string {
                try {
                    return agent($instructions)->prompt($question, provider: $provider)->text;
                } catch (Throwable $e) {
                    return "This member did not answer: {$e->getMessage()}";
                }
            };
        }

        return json_encode([
            'question' => $question,
            'answers' => Concurrency::run($sitting, timeout: 120),
        ], JSON_PRETTY_PRINT);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()
                ->description('The question to put to the council, restated in full. Members cannot see the conversation, so include every detail they need.')
                ->required(),
        ];
    }
}
