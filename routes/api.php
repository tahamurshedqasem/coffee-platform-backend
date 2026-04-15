<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\FarmController;
use App\Http\Controllers\API\BatchController;
use App\Http\Controllers\API\IrrigationController;
use App\Http\Controllers\API\AIController;
use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\ReportController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/verify-batch/{qrCode}', [BatchController::class, 'verify']);

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/wallet', [AuthController::class, 'updateWallet']);
    
    // Farm routes
    Route::apiResource('farms', FarmController::class);
    Route::get('farms/{id}/stats', [FarmController::class, 'stats']);
    
    // Batch routes
    Route::apiResource('batches', BatchController::class);
    Route::put('batches/{id}/blockchain', [BatchController::class, 'updateBlockchain']);
    
    // Irrigation routes
    Route::get('irrigation', [IrrigationController::class, 'index']);
    Route::post('irrigation/recommend', [IrrigationController::class, 'getRecommendation']);
    Route::post('irrigation', [IrrigationController::class, 'store']);
    Route::get('irrigation/stats', [IrrigationController::class, 'stats']);
    
    // AI routes
    Route::post('ai/predict/irrigation', [AIController::class, 'predictIrrigation']);
    Route::post('ai/predict/quality', [AIController::class, 'predictQuality']);
    Route::post('ai/predict/yield', [AIController::class, 'predictYield']);
    Route::get('ai/insights', [AIController::class, 'getInsights']);
    
    // Admin only routes
    Route::middleware(['admin'])->group(function () {
        Route::get('admin/users', [AdminController::class, 'users']);
        Route::put('admin/users/{id}/status', [AdminController::class, 'updateUserStatus']);
        Route::delete('admin/users/{id}', [AdminController::class, 'deleteUser']);
        Route::get('admin/dashboard/stats', [AdminController::class, 'dashboardStats']);
        
    });
    Route::middleware(['auth:sanctum', 'admin'])->prefix('reports')->group(function () {
    Route::get('/', [ReportController::class, 'generate']);
    Route::get('/summary', [ReportController::class, 'generate'])->defaults('type', 'summary');
    Route::get('/farmers', [ReportController::class, 'generate'])->defaults('type', 'farmers');
    Route::get('/production', [ReportController::class, 'generate'])->defaults('type', 'production');
    Route::get('/irrigation', [ReportController::class, 'generate'])->defaults('type', 'irrigation');
    Route::get('/quality', [ReportController::class, 'generate'])->defaults('type', 'quality');
    Route::get('/blockchain', [ReportController::class, 'generate'])->defaults('type', 'blockchain');
    Route::get('/export/csv', [ReportController::class, 'generate'])->defaults('format', 'csv');
    Route::get('/export/pdf', [ReportController::class, 'generate'])->defaults('format', 'pdf');
});

// Farmer report (accessible by farmers)
Route::middleware(['auth:sanctum'])->get('/reports/farmer', [ReportController::class, 'farmerReport']);
Route::middleware(['auth:sanctum', 'admin'])->get('/reports/farmer/{id}', [ReportController::class, 'farmerReport']);
});