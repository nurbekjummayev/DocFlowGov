<?php

use App\Http\Controllers\Api\SectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the application and are assigned the "api"
| middleware group. They are prefixed with /api.
|
*/

// Get users for assignment dropdown
Route::get('users', [SectionController::class, 'users']);

Route::prefix('attachments/{attachment}')->group(function () {
    Route::get('sections', [SectionController::class, 'index']);
    Route::post('sections', [SectionController::class, 'store']);
    Route::delete('sections/{section}', [SectionController::class, 'destroy']);
});

Route::prefix('sections/{section}')->group(function () {
    Route::get('comments', [SectionController::class, 'comments']);
    Route::post('comments', [SectionController::class, 'addComment']);
    Route::patch('assignment-status', [SectionController::class, 'updateAssignmentStatus']);
});
