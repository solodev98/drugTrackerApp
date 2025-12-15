<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DrugSearchController;
use App\Http\Controllers\MedicationController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public search endpoint with rate limiting
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/drugs/search', [DrugSearchController::class, 'search']);
});

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Medication endpoints
    Route::post('/medications', [MedicationController::class, 'addDrug']);
    Route::delete('/medications/{rxcui}', [MedicationController::class, 'deleteDrug']);
    Route::get('/medications', [MedicationController::class, 'getUserDrugs']);
});

