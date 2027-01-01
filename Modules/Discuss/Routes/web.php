<?php

use App\Training\Routes as ExampleRoutes;
use Illuminate\Support\Facades\Route;
use Modules\Discuss\Http\Controllers\ChannelController;
use Modules\Discuss\Http\Controllers\MessageController;

// Scanner lõi đã bọc web + module.active:Discuss; vẫn phải thêm auth/can ở đây.
// Giới hạn 18 chữ số: ID quá lớn trả 404 thay vì lỗi 500.
$id = '[0-9]{1,18}';
Route::prefix('modules/discuss')->name('modules.discuss.')
    ->middleware(['auth', 'can:access Discuss'])
    ->group(function () use ($id) {
        Route::view('/', 'discuss::index')->name('index');

        Route::controller(ChannelController::class)->group(function () use ($id) {
            Route::get('/users', 'users')->name('users');
            Route::get('/channels', 'index')->name('channels.index');
            Route::post('/channels', 'store')->name('channels.store');
            Route::get('/channels/{channel}', 'show')->where('channel', $id)->name('channels.show');
            Route::post('/channels/{channel}/join', 'join')->where('channel', $id)->name('channels.join');
            Route::patch('/channels/{channel}/privacy', 'privacy')->where('channel', $id)->name('channels.privacy');
            Route::post('/channels/{channel}/members', 'addMember')->where('channel', $id)->name('members.store');
            Route::patch('/channels/{channel}/members/{user}', 'changeRole')->where(['channel' => $id, 'user' => $id])->name('members.update');
            Route::delete('/channels/{channel}/members/{user}', 'removeMember')->where(['channel' => $id, 'user' => $id])->name('members.destroy');
        });

        Route::controller(MessageController::class)->group(function () use ($id) {
            Route::get('/channels/{channel}/messages', 'index')->where('channel', $id)->name('messages.index');
            Route::post('/channels/{channel}/messages', 'store')->where('channel', $id)->name('messages.store');
            Route::put('/channels/{channel}/read', 'read')->where('channel', $id)->name('messages.read');
            Route::get('/messages/{message}/thread', 'thread')->where('message', $id)->name('messages.thread');
            Route::patch('/messages/{message}', 'update')->where('message', $id)->name('messages.update');
            Route::post('/messages/{message}/recall', 'recall')->where('message', $id)->name('messages.recall');
        });
    });

// Trang thực hành mẫu vẫn giữ tại /modules/discuss/examples.
ExampleRoutes::register('Discuss', 'discuss');
