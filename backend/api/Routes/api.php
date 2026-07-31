<?php

use App\Api\Controllers\AuthController;
use App\Api\Controllers\TripController;
use App\Api\Controllers\ExpenseController;
use App\Api\Controllers\AiController;
use Api\Middleware\AuthMiddleware;

// Public Auth Routes (no middleware)
Route::post('/register', [AuthController::class, 'store']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware(AuthMiddleware::class);

// Protected Trip Routes
Route::group(['middleware' => AuthMiddleware::class], function () {
    Route::get('/trips', [TripController::class, 'index']);
    Route::post('/trips', [TripController::class, 'store']);
    Route::get('/trips/{id}', [TripController::class, 'show']);
    Route::put('/trips/{id}', [TripController::class, 'update']);
    Route::delete('/trips/{id}', [TripController::class, 'destroy']);
    Route::post('/trips/{id}/itinerary', [TripController::class, 'generateItinerary']);

    // Expense Routes
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::get('/expenses/{trip_id}', [ExpenseController::class, 'index']);
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);

    // AI Routes
    Route::post('/ai/chat', [AiController::class, 'chat']);
    Route::post('/ai/translate', [AiController::class, 'translate']);

    // Weather & Maps Routes (public or with trip context)
    Route::get('/weather', function () use ($request) {
        // Use TripService to get weather for destination
    });

    Route::get('/maps', function () use ($request) {
        // Get location recommendations
    });
});