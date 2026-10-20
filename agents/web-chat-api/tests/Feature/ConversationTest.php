<?php

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

function sendMessage(string $text, ?string $threadId = null): array
{
    return test()->postJson('/converse/assistant/api', [
        'threadId' => $threadId,
        'messages' => [
            ['id' => (string) Str::uuid7(), 'role' => 'user', 'content' => $text],
        ],
    ])->assertAccepted()->json();
}

beforeEach(function () {
    Queue::fake();
});

test('a guest can start a conversation without a session', function () {
    $response = $this->postJson('/converse/assistant/api', [
        'messages' => [
            ['id' => (string) Str::uuid7(), 'role' => 'user', 'content' => 'Hello'],
        ],
    ]);

    $response->assertAccepted()
        ->assertJsonStructure(['threadId', 'runId', 'offset'])
        ->assertCookieMissing(config('session.cookie'));
});

test('a conversation can be read back', function () {
    ['threadId' => $threadId] = sendMessage('Hello');

    $this->getJson("/api/conversations/{$threadId}")
        ->assertOk()
        ->assertJsonPath('threadId', $threadId)
        ->assertJsonPath('endpoint', '/converse/assistant/api')
        ->assertJsonPath('messages.0.content', 'Hello');
});

test('an unknown conversation is not found', function () {
    $this->getJson('/api/conversations/missing')->assertNotFound();
});

test('a conversation can be deleted', function () {
    ['threadId' => $threadId] = sendMessage('Hello');

    $this->deleteJson("/api/conversations/{$threadId}")->assertNoContent();

    $this->getJson("/api/conversations/{$threadId}")->assertNotFound();
});

test('the session-backed web connection is not registered', function () {
    $this->postJson('/converse/assistant/web', [])->assertNotFound();
});
