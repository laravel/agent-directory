<?php

declare(strict_types=1);

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Helper;
use Opis\JsonSchema\Validator;

it('is valid JSON', function (): void {
    expect(fn (): array => manifest())->not->toThrow(JsonException::class);
});

it('points at the schema in this repository', function (): void {
    $declared = dirname(manifestPath()).'/'.manifest()['$schema'];

    expect(realpath($declared))->toBe(
        realpath(schemaPath()),
        'The manifest\'s $schema must resolve to schema/directory-v1.json in this checkout.',
    );
});

it('matches the schema it declares', function (): void {
    $schema = json_decode(file_get_contents(schemaPath()), true, 512, JSON_THROW_ON_ERROR);

    $result = (new Validator())->validate(Helper::toJSON(manifest()), Helper::toJSON($schema));

    $errors = $result->hasError()
        ? (new ErrorFormatter())->format($result->error())
        : [];

    expect($errors)->toBe([], 'The manifest does not satisfy '.basename(schemaPath()).'.');
});

it('has unique slugs', function (): void {
    foreach (['categories', 'integrations', 'agents'] as $collection) {
        $slugs = array_column(manifest()[$collection], 'slug');

        expect(array_diff_assoc($slugs, array_unique($slugs)))->toBe(
            [],
            "Duplicate slug in {$collection}.",
        );
    }
});

it('orders categories by a unique position', function (): void {
    $positions = array_column(manifest()['categories'], 'position');

    expect(array_diff_assoc($positions, array_unique($positions)))->toBe([], 'Duplicate category position.');
    expect($positions)->toBe(range(1, count($positions)), 'Category positions must run 1..n with no gaps.');
});

it('only references categories and integrations the manifest defines', function (): void {
    $categories = array_column(manifest()['categories'], 'slug');
    $integrations = array_column(manifest()['integrations'], 'slug');
    $unknown = [];

    foreach (manifest()['agents'] as $agent) {
        if (! in_array($agent['category'], $categories, true)) {
            // The import skips an agent with an unknown category in silence.
            $unknown[] = "[{$agent['slug']}] category '{$agent['category']}'";
        }

        foreach ($agent['integrations'] ?? [] as $integration) {
            if (! in_array($integration, $integrations, true)) {
                $unknown[] = "[{$agent['slug']}] integration '{$integration}'";
            }
        }
    }

    expect($unknown)->toBe([], 'The manifest references slugs it does not define.');
});

it('describes every agent in plain text, not Markdown', function (): void {
    $markdown = [
        'a link' => '/\]\(/',
        'bold' => '/\*\*/',
        'a heading, quote, or list' => '/^\s*(?:[#>]|[-*+] |\d+\. )/m',
    ];
    $found = [];

    foreach (manifest()['agents'] as $agent) {
        foreach ($markdown as $construct => $pattern) {
            if (preg_match($pattern, $agent['description'] ?? '') === 1) {
                $found[] = "[{$agent['slug']}] description contains {$construct}";
            }
        }
    }

    expect($found)->toBe([], 'Descriptions render as plain text on the site.');
});

it('stays canonically formatted', function (): void {
    $canonical = json_encode(
        manifest(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    )."\n";

    expect(manifestSource())->toBe(
        $canonical,
        'agents.json is not canonically formatted. Run: composer format',
    );
});
