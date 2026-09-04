<?php

namespace App\Bots;

use Laravel\Converse\BotEvents\Action;
use Laravel\Converse\BotEvents\Command;
use Laravel\Converse\BotEvents\Reaction;
use Laravel\Converse\Cards\Actions;
use Laravel\Converse\Cards\Button;
use Laravel\Converse\Cards\Card;
use Laravel\Converse\Cards\Field;
use Laravel\Converse\Cards\Fields;
use Laravel\Converse\Contracts\HandlesActions;
use Laravel\Converse\Contracts\HandlesCommands;
use Laravel\Converse\Contracts\HandlesReactions;
use Laravel\Converse\Enums\Emoji;
use Laravel\Converse\Markdown;
use Laravel\Converse\SentMessage;

class SlackHandler implements HandlesActions, HandlesCommands, HandlesReactions
{
    protected const USAGE = 'Usage: `/poll Question? | Option A | Option B`';

    /**
     * `/poll Question? | Option A | Option B` posts a card with one vote button per option.
     */
    public function handleCommand(Command $command): void
    {
        if ($command->command() !== 'poll') {
            $command->thread()->sendEphemeral(Markdown::make("Unknown command [/{$command->command()}]. ".self::USAGE));

            return;
        }

        $parts = array_filter(array_map(trim(...), explode('|', $command->text())), fn (string $part) => $part !== '');
        $question = array_shift($parts) ?? '';

        if ($question === '' || count($parts) < 2) {
            $command->thread()->sendEphemeral(Markdown::make(self::USAGE));

            return;
        }

        $poll = ['question' => $question, 'options' => $parts, 'votes' => []];

        $sent = $command->thread()->send($this->card($poll));

        $command->thread()->putMeta("poll:{$sent->id()}", $poll);
    }

    /**
     * A vote button click records one vote per user and redraws the tally in place.
     */
    public function handleAction(Action $action): void
    {
        $thread = $action->thread();
        $poll = $thread->meta("poll:{$action->messageId()}");

        if (! str_starts_with($action->actionId(), 'vote-') || $poll === null) {
            return;
        }

        $poll['votes'][$action->user()->id()] = (int) $action->value();

        $thread->putMeta("poll:{$action->messageId()}", $poll);

        (new SentMessage($thread, (string) $action->messageId()))->edit($this->card($poll));
    }

    /**
     * An :eyes: reaction on any message asks the agent to summarize the thread.
     */
    public function handleReaction(Reaction $reaction): void
    {
        if ($reaction->isAdded() && $reaction->is(Emoji::Eyes)) {
            $reaction->thread()->prompt('Summarize this thread in three short bullets.');
        }
    }

    /**
     * @param  array{question: string, options: list<string>, votes: array<string, int>}  $poll
     */
    protected function card(array $poll): Card
    {
        $tally = array_count_values($poll['votes']);

        $fields = [];
        $buttons = [];

        foreach ($poll['options'] as $index => $option) {
            $fields[] = Field::make($option, (string) ($tally[$index] ?? 0));
            $buttons[] = Button::make("vote-{$index}")->withLabel($option)->withValue($index);
        }

        return Card::make($poll['question'])
            ->withChildren(Fields::make(...$fields), Actions::make(...$buttons))
            ->withFallback("Poll: {$poll['question']}");
    }
}
