<?php

use Laravel\Converse\BotEvents\Action;
use Laravel\Converse\BotEvents\Command;
use Laravel\Converse\Cards\Card;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Thread;
use Laravel\Converse\User;

it('starts a poll from a slash command', function () {
    $fake = Converse::fake();

    Converse::incoming('slack-agent', new Command(
        thread: new Thread('slack', 'C0123456789'),
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes | No',
    ));

    $fake->assertSent(fn ($content) => $content instanceof Card && $content->title() === 'Ship on Friday?');
});

it('tallies votes when a button is clicked', function () {
    $fake = Converse::fake();

    $thread = new Thread('slack', 'C0123456789');

    Converse::incoming('slack-agent', new Command(
        thread: $thread,
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes | No',
    ));

    Converse::incoming('slack-agent', new Action(
        thread: $thread,
        actionId: 'vote-1',
        user: new User('U0000002', name: 'Sam'),
        value: '1',
        messageId: 'fake-1',
    ));

    expect($fake->edited())->toHaveCount(1);

    $fields = $fake->edited()->first()['content']->children()->first()->children();

    expect($fields[0]->label())->toBe('Yes')
        ->and($fields[0]->value())->toBe('0')
        ->and($fields[1]->label())->toBe('No')
        ->and($fields[1]->value())->toBe('1');
});

it('rejects a poll with fewer than two options', function () {
    $fake = Converse::fake();

    Converse::incoming('slack-agent', new Command(
        thread: new Thread('slack', 'C0123456789'),
        command: 'poll',
        user: new User('U0000001', name: 'Jane'),
        text: 'Ship on Friday? | Yes',
    ));

    $fake->assertSent('Usage:');
});
