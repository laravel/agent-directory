<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/chat')->name('home');

Route::controller(ChatController::class)->group(function () {
    Route::get('chat', 'index')->name('chat');
    Route::post('chat/new', 'store')->name('chat.new');
    Route::get('chat/{conversation}', 'show')->name('chat.show');
    Route::delete('chat/{conversation}', 'destroy')->name('chat.destroy');
});
