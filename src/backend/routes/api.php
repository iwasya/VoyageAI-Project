<?php

use App\Controllers\AuthController;
use App\Controllers\TripController;
use App\Controllers\ExpenseController;
use App\Controllers\AiController;
use App\Controllers\WeatherController;
use App\Controllers\MapsController;

// Auth Routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Trip Routes
Route::get('/api/trips', [TripController::class, 'index']);
Route::post('/api/trips', [TripController::class, 'store']);

// AI Routes
Route::post('/api/ai/generate', [AiController::class, 'generateItinerary']);
Route::post('/api/ai/chat', [AiController::class, 'chat']);

// Weather Routes
Route::get('/api/weather', [WeatherController::class, 'getForecast']);
Route::get('/api/maps', [MapsController::class, 'getLocations']);

// Expense Routes
Route::post('/api/expenses', [ExpenseController::class, 'store']);