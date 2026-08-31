<?php

declare(strict_types=1);

/**
 * The manifest, decoded as arrays.
 *
 * @return array<string, mixed>
 */
function manifest(): array
{
    return json_decode(manifestSource(), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * The raw bytes of the manifest, exactly as they sit on disk.
 */
function manifestSource(): string
{
    return file_get_contents(manifestPath());
}

function manifestPath(): string
{
    return dirname(__DIR__).'/agents.json';
}

function schemaPath(): string
{
    return dirname(__DIR__).'/schema/directory-v1.json';
}
