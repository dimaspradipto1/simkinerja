<?php

use App\Http\Controllers\Api\ExternalActivityController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/integrations')->group(function () {
    Route::get('/health', [ExternalActivityController::class, 'health']);
    Route::post('/kegiatan-harian', [ExternalActivityController::class, 'store']);
    Route::delete('/kegiatan-harian', [ExternalActivityController::class, 'destroy']);
    Route::post('/kegiatan-harian/delete', [ExternalActivityController::class, 'destroy']);
});
