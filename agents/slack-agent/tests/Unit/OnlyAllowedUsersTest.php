<?php

use Laravel\Converse\BotEvents\Command;
use Laravel\Converse\Cards\Card;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Thread;
use Laravel\Converse\User;

function poll(string $user): Command
{
    return new Command(
        thread: new Thread('slack', 'C0123456789'),
        command: 'poll',
        user: new User($user, name: 'Jane'),
        text: 'Ship on Friday? | Yes | No',
    );
}

it('lets an allowed user through', function () {
    config(['services.slack.allowed_users' => 'U0000001, U0000002']);

    $fake = Converse::fake();

    Converse::incoming('slack-agent', poll('U0000002'));

    $fake->assertSent(fn ($content) => $content instanceof Card);
});

it('drops events from everyone else', function () {
    config(['services.slack.allowed_users' => 'U0000001']);

    $fake = Converse::fake();

    Converse::incoming('slack-agent', poll('U0000009'));

    $fake->assertSent('limited to a few people');

    expect($fake->sent())->toHaveCount(1);
});
