<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LocaleController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\TranslationExportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function (): void {
    // Auth
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);

    // Locales
    Route::apiResource('locales', LocaleController::class);

    // Tags
    Route::apiResource('tags', TagController::class);

    // Translations
    Route::get('/translations/search', [TranslationController::class, 'search']);
    Route::apiResource('translations', TranslationController::class);

    // Translation Export (JSON for frontend apps)
    Route::get('/export/{locale}', [TranslationExportController::class, 'export']);
});
