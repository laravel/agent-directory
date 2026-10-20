<?php

namespace App\Actions\Chat;

use App\Actions\Chat\Concerns\QueriesConversations;
use Laravel\Converse\Models\Thread;

class ListConversations
{
    use QueriesConversations;

    /**
     * @return list<array{id: string, title: string, updatedAt: string}>
     */
    public function handle(string $owner): array
    {
        return $this->threads($owner)
            ->join('agent_conversations', 'agent_conversations.id', '=', 'converse_threads.agent_conversation_id')
            ->latest('converse_threads.updated_at')
            ->limit(50)
            ->get(['converse_threads.*', 'agent_conversations.title'])
            ->map(fn (Thread $thread): array => [
                'id' => (string) $thread->toThread()->id(),
                'title' => $thread->title ?? 'New conversation',
                'updatedAt' => $thread->updated_at->toIso8601String(),
            ])
            ->all();
    }
}
