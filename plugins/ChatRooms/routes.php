<?php

use Illuminate\Support\Facades\Route;
use Plugins\ChatRooms\Http\Controllers\ChatRoomAdminController;
use Plugins\ChatRooms\Http\Controllers\ChatWidgetController;

// Endpoints do widget flutuante (disponível para qualquer usuário logado participante de salas)
Route::middleware(['web', 'auth'])
    ->prefix('admin/chat')
    ->name('admin.chat.')
    ->group(function () {
        Route::get('summary', [ChatWidgetController::class, 'summary'])->name('summary');
        Route::get('rooms/{room:uuid}/messages', [ChatWidgetController::class, 'messages'])->name('messages.index');
        Route::post('rooms/{room:uuid}/messages', [ChatWidgetController::class, 'storeMessage'])
            ->middleware('throttle:30,1')
            ->name('messages.store');
        Route::post('rooms/{room:uuid}/read', [ChatWidgetController::class, 'markRead'])->name('read');
        Route::patch('rooms/{room:uuid}/preferences', [ChatWidgetController::class, 'updatePreferences'])->name('preferences');
        Route::delete('messages/{message}', [ChatWidgetController::class, 'deleteMessage'])->name('messages.destroy');

        // Moderação dentro da sala
        Route::get('rooms/{room:uuid}/members', [ChatWidgetController::class, 'members'])->name('members.index');
        Route::patch('rooms/{room:uuid}/members/{user}', [ChatWidgetController::class, 'updateMember'])->name('members.update');
        Route::patch('rooms/{room:uuid}/lock', [ChatWidgetController::class, 'toggleLock'])->name('lock');

        Route::patch('rooms/{room:uuid}/pin', [ChatWidgetController::class, 'togglePin'])->name('pin');
        Route::get('attachments/{message}', [ChatWidgetController::class, 'attachment'])->name('attachment');
        Route::post('messages/{message}/react', [ChatWidgetController::class, 'react'])
            ->middleware('throttle:60,1')
            ->name('react');
    });

// Gerenciamento de salas no painel (restringido por manage-chats no controller)
Route::middleware(['web', 'auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('chat-rooms', ChatRoomAdminController::class)->except(['show']);
    });
