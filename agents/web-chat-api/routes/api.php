<?php

use App\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;

Route::controller(ConversationController::class)->group(function () {
    Route::get('conversations/{conversation}', 'show')->name('conversations.show');
    Route::delete('conversations/{conversation}', 'destroy')->name('conversations.destroy');
});
