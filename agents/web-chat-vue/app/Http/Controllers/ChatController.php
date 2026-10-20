<?php

namespace App\Http\Controllers;

use App\Actions\Chat\DeleteConversation;
use App\Actions\Chat\ListConversations;
use App\Actions\Chat\OpenConversation;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Converse\BotRegistrar;
use Laravel\Converse\Drivers\Web\ChatProps;
use Laravel\Converse\Facades\Converse;

class ChatController extends Controller
{
    public function __construct(
        protected ListConversations $conversations,
        protected BotRegistrar $bots,
    ) {}

    public function index(Request $request): Response
    {
        $isNew = $request->session()->has('new_conversation');

        return $this->render($request, fn () => Converse::chat('assistant', new: $isNew));
    }

    public function store(): RedirectResponse
    {
        return to_route('chat')->with('new_conversation', true);
    }

    public function show(Request $request, string $conversation, OpenConversation $open): Response
    {
        return $this->render($request, fn () => $open->handle($this->owner($request), $conversation));
    }

    public function destroy(Request $request, string $conversation, DeleteConversation $delete): RedirectResponse
    {
        $delete->handle($this->owner($request), $conversation);

        if (url()->previous() === route('chat.show', $conversation)) {
            return to_route('chat');
        }

        return back();
    }

    /**
     * Render the chat page. Both props are closures, so the reload after each
     * answer, which only asks for the conversations, skips building the chat.
     *
     * @param  Closure(): ChatProps  $chat
     */
    protected function render(Request $request, Closure $chat): Response
    {
        return Inertia::render('Chat', [
            'chat' => $chat,
            'conversations' => fn () => $this->conversations->handle($this->owner($request)),
        ]);
    }

    /**
     * The signed in user, or the guest's session, whose chats these are.
     */
    protected function owner(Request $request): string
    {
        $driver = $this->bots->webConnection('assistant');

        return $driver->owner($request, $this->bots->webUser($request, $driver), $this->bots->get('assistant'))
            ?? throw new AuthenticationException;
    }
}
