<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PredictionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('ml')->name('ml.')->group(function (): void {
    Route::get('/health', [PredictionController::class, 'health'])->name('health');
    Route::get('/predict/daily', [PredictionController::class, 'daily'])->name('predict.daily');
    Route::get('/predict/summary', [PredictionController::class, 'summary'])->name('predict.summary');
    Route::get('/predict/spot/{spotId}', [PredictionController::class, 'spot'])->whereNumber('spotId')->name('predict.spot');
    Route::get('/predict/titik', [PredictionController::class, 'titik'])->name('predict.titik');
    Route::get('/spots', [PredictionController::class, 'spots'])->name('spots');
});
