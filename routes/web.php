<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DmController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MessageReadController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'chat.index' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');

    Route::post('chat/{conversation}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::post('chat/{conversation}/read', [MessageReadController::class, 'store'])->name('messages.read');

    Route::post('rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::post('rooms/{conversation}/join', [RoomController::class, 'join'])->name('rooms.join');

    Route::post('dms/{user}', [DmController::class, 'store'])->name('dms.store');
});
