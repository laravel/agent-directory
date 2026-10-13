<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class RecordDriftTool implements Tool
{
    /**
     * The ledger every recorded drift is appended to.
     */
    public const LEDGER = 'drifts.json';

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Record one drift between the spec, the real behavior, and the docs in the drift ledger. Says whether it is new or was already recorded, so a check reports only what changed.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        // ponytail: one JSON file on the default disk; move to a table if runs ever overlap.
        $ledger = Storage::json(static::LEDGER) ?? [];

        $drift = [
            'surface' => $request->string('surface')->trim()->toString(),
            'kind' => $request->string('kind')->toString(),
            'summary' => $request->string('summary')->trim()->toString(),
            'evidence' => $request->string('evidence')->trim()->toString(),
        ];

        foreach ($ledger as $known) {
            if ($known['surface'] === $drift['surface'] && $known['summary'] === $drift['summary']) {
                return "Already recorded on {$known['recorded_at']}. Not new.";
            }
        }

        $ledger[] = [...$drift, 'recorded_at' => now()->toDateString()];

        Storage::put(static::LEDGER, json_encode($ledger, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return 'Recorded. New drift, '.count($ledger).' in the ledger.';
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'surface' => $schema->string()->description('The endpoint and field, e.g. "GET /v2/invoices total".')->required(),
            'kind' => $schema->string()->enum(['breaking', 'behavioral', 'undocumented', 'docs', 'deprecation'])->required(),
            'summary' => $schema->string()->description('One line: what the spec or docs say against what actually happens.')->required(),
            'evidence' => $schema->string()->description('The request and response, spec line, or doc passage that shows it. Never include keys or tokens.')->required(),
        ];
    }
}
