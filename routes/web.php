<?php

use App\Http\Controllers\MessagePhotoController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('chats/{conversation?}', 'pages::chats')->name('chats');
    Route::get('messages/{message}/photo', MessagePhotoController::class)->name('messages.photo');
});

require __DIR__.'/settings.php';
