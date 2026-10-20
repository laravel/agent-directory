<?php

namespace App\Ai\Memory;

use Illuminate\Support\Facades\Cache;

class Memory
{
    /**
     * Get every memory, keyed by its name.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return Cache::store('database')->get('memory', []);
    }

    /**
     * Save a memory, replacing any memory with the same name.
     */
    public static function save(string $name, string $content): void
    {
        static::update(fn (array $memories): array => [...$memories, $name => $content]);
    }

    /**
     * Delete a memory, returning whether there was one to delete.
     */
    public static function forget(string $name): bool
    {
        $existed = false;

        static::update(function (array $memories) use ($name, &$existed): array {
            $existed = array_key_exists($name, $memories);

            unset($memories[$name]);

            return $memories;
        });

        return $existed;
    }

    /**
     * Rewrite the memories under a lock, so two turns saving at once never
     * overwrite each other.
     *
     * @param  callable(array<string, string>): array<string, string>  $callback
     */
    protected static function update(callable $callback): void
    {
        Cache::store('database')->lock('memory:lock', 10)->block(5, function () use ($callback): void {
            Cache::store('database')->forever('memory', $callback(static::all()));
        });
    }
}
