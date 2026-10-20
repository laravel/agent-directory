<?php

namespace App\Http\Controllers;

use App\Actions\Chat\DeleteConversation;
use App\Actions\Chat\OpenConversation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Converse\BotRegistrar;

class ConversationController
{
    public function __construct(
        protected BotRegistrar $bots,
    ) {}

    public function show(Request $request, string $conversation, OpenConversation $open): JsonResponse
    {
        return response()->json($open->handle($this->owner($request), $conversation));
    }

    public function destroy(Request $request, string $conversation, DeleteConversation $delete): Response
    {
        $delete->handle($this->owner($request), $conversation);

        return response()->noContent();
    }

    /**
     * The authenticated caller, or the shared guest, whose chats these are.
     */
    protected function owner(Request $request): string
    {
        $driver = $this->bots->webConnection('assistant');

        return $driver->owner($request, $this->bots->webUser($request, $driver), $this->bots->get('assistant'))
            ?? throw new AuthenticationException;
    }
}
