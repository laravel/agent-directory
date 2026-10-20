<?php

test('the home page opens the chat', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('chat'));
});
