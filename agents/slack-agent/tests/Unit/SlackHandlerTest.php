<?php

use Laravel\Converse\BotEvents\Action;
use Laravel\Converse\BotEvents\Command;
use Laravel\Converse\Cards\Card;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\ValueObjects\ThreadId;
use Laravel\Converse\ValueObjects\User;

it('starts a poll from a slash command', function () {
    $fake = Converse::fake();

    Converse::incoming('slack-agent', new Command(
        threadId: new ThreadId('slack', 'C0123456789'),
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes | No',
    ));

    $fake->assertSent(fn ($content) => $content instanceof Card && $content->title === 'Ship on Friday?');
});

it('tallies votes when a button is clicked', function () {
    $fake = Converse::fake();

    $threadId = new ThreadId('slack', 'C0123456789');

    Converse::incoming('slack-agent', new Command(
        threadId: $threadId,
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes | No',
    ));

    Converse::incoming('slack-agent', new Action(
        threadId: $threadId,
        actionId: 'vote-1',
        user: new User('U0000002', name: 'Sam'),
        value: '1',
        messageId: 'fake-1',
    ));

    expect($fake->edited)->toHaveCount(1);

    $fields = $fake->edited[0]['content']->children[0]->children;

    expect($fields[0])->label->toBe('Yes')->value->toBe('0')
        ->and($fields[1])->label->toBe('No')->value->toBe('1');
});

it('rejects a poll with fewer than two options', function () {
    $fake = Converse::fake();

    Converse::incoming('slack-agent', new Command(
        threadId: new ThreadId('slack', 'C0123456789'),
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes',
    ));

    $fake->assertSent('Usage:');
});
