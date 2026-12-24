<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ContactController::class, 'index'])
    ->name('contact.index');

// 公開フォームは誰でも送れるため、同じ IP からの連続送信を制限する
Route::post('/contacts/confirm', [ContactController::class, 'confirm'])
    ->middleware('throttle:30,1')
    ->name('contacts.confirm');

Route::post('/contacts', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contacts.store');

Route::get('/thanks', function () {
    return view('contact.thanks');
})
    ->name('contact.thanks');

Route::middleware('auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])
        ->name('admin.index');

    Route::get('/admin/contacts/{contact}', [AdminController::class, 'show'])
        ->name('admin.contacts.show');

    Route::delete('/admin/contacts/{contact}', [AdminController::class, 'destroy'])
        ->name('admin.contacts.destroy');

    Route::get('/contacts/export', [ContactController::class, 'export'])
        ->name('contacts.export');

    Route::post('/admin/tags', [TagController::class, 'store'])
        ->name('admin.tags.store');

    Route::get('/admin/tags/{tag}/edit', [TagController::class, 'edit'])
        ->name('admin.tags.edit');

    Route::put('/admin/tags/{tag}', [TagController::class, 'update'])
        ->name('admin.tags.update');

    Route::delete('/admin/tags/{tag}', [TagController::class, 'destroy'])
        ->name('admin.tags.destroy');
});
