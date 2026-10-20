<?php

namespace App\Actions\Chat;

use App\Actions\Chat\Concerns\QueriesConversations;
use Laravel\Converse\Bot;
use Laravel\Converse\Drivers\Web\ChatProps;
use Laravel\Converse\Drivers\Web\WebChat;
use Laravel\Converse\Drivers\Web\WebDriver;
use Laravel\Converse\Facades\Converse;

/**
 * Extends WebChat because Converse::chat() can only open the latest conversation.
 */
class OpenConversation extends WebChat
{
    use QueriesConversations;

    protected string $conversation;

    public function handle(string $owner, string $conversation): ChatProps
    {
        abort_if($this->findThread($owner, $conversation) === null, 404);

        $this->conversation = $conversation;

        return $this->for(Converse::get('assistant'));
    }

    protected function threadId(Bot $bot, WebDriver $driver, string $owner, bool $new): string
    {
        return $this->conversation;
    }
}
