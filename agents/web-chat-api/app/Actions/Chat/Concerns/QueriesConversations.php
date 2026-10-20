<?php

namespace App\Actions\Chat\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Laravel\Converse\Models\Thread;

/**
 * Converse files each owner's chats under one channel named after the owner,
 * which is either the authenticated caller or the shared guest.
 */
trait QueriesConversations
{
    /**
     * @return Builder<Thread>
     */
    protected function threads(string $owner): Builder
    {
        return Thread::query()
            ->where('bot', 'assistant')
            ->where('connection', 'api')
            ->where('channel', $owner);
    }

    protected function findThread(string $owner, string $conversation): ?Thread
    {
        return $this->threads($owner)
            ->where('external_id', rawurlencode($owner).':'.rawurlencode($conversation))
            ->first();
    }
}
