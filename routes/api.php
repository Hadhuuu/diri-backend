<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JournalController;

// Rute Publik (Bisa diakses tanpa login)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rute Privat (Harus login / punya token dulu)
Route::middleware('auth:sanctum')->group(function () {
    
    // User
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Moods
    Route::get('/moods', [JournalController::class, 'getMoods']);

    // Journals
    Route::post('/journals', [JournalController::class, 'store']); // Nulis jurnal
    Route::get('/journals', [JournalController::class, 'index']);  // Baca jurnal

    Route::get('/letters', [\App\Http\Controllers\Api\LetterController::class, 'index']);
    Route::post('/letters', [\App\Http\Controllers\Api\LetterController::class, 'store']);

    Route::post('/journals/{id}', [\App\Http\Controllers\Api\JournalController::class, 'update']); 
    Route::delete('/journals/{id}', [\App\Http\Controllers\Api\JournalController::class, 'destroy']);

    Route::get('/journals/calendar', [\App\Http\Controllers\Api\JournalController::class, 'getCalendarData']);

    Route::post('/update-profile', [\App\Http\Controllers\Api\AuthController::class, 'updateProfile']);

    Route::post('/journals/{id}/pin', [\App\Http\Controllers\Api\JournalController::class, 'togglePin']);
});