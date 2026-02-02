<?php

use App\Http\Controllers\AttachmentEditorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/attachments/{attachment}/editor', [AttachmentEditorController::class, 'editor'])
    ->name('attachments.editor');

Route::post('/attachments/{attachment}/callback', [AttachmentEditorController::class, 'callback'])
    ->name('attachments.callback')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
