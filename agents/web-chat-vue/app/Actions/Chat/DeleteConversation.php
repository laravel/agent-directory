<?php

namespace App\Actions\Chat;

use App\Actions\Chat\Concerns\QueriesConversations;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Models\Conversation;

class DeleteConversation
{
    use QueriesConversations;

    public function handle(string $owner, string $conversation): void
    {
        $thread = $this->findThread($owner, $conversation);

        if ($thread === null) {
            return;
        }

        DB::transaction(function () use ($thread): void {
            $agentConversation = Conversation::find($thread->agent_conversation_id);

            $agentConversation?->messages()->delete();
            $agentConversation?->delete();

            $thread->delete();
        });
    }
}
