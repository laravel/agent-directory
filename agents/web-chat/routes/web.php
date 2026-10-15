<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Converse\Facades\Converse;

Route::inertia('/', 'Welcome')->name('home');

Route::get('chat', function (Request $request) {
    return Inertia::render('Chat', [
        'chat' => Converse::chat('assistant', new: $request->session()->has('new_conversation')),
    ]);
})->middleware(['auth', 'verified'])->name('chat');

Route::post('chat/new', function () {
    return to_route('chat')->with('new_conversation', true);
})->middleware(['auth', 'verified'])->name('chat.new');
