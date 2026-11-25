<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\SpotController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// RESTful CRUD Endpoints Laporan Petugas & Admin (FR03, FR04, FR15, FR16)
Route::prefix('laporan')->name('laporan.')->group(function (): void {
    Route::get('/', [LaporanController::class, 'index'])->name('index');
    Route::post('/', [LaporanController::class, 'store'])->name('store');
    Route::put('/{id}', [LaporanController::class, 'update'])->whereNumber('id')->name('update');
    Route::patch('/{id}/verifikasi', [LaporanController::class, 'verifikasi'])->whereNumber('id')->name('verifikasi');
    Route::delete('/{id}', [LaporanController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

// RESTful CRUD Endpoints Master Petugas UPK BA (FR17, FR18, FR19, FR20)
Route::prefix('petugas')->name('petugas.')->group(function (): void {
    Route::get('/', [PetugasController::class, 'index'])->name('index');
    Route::post('/', [PetugasController::class, 'store'])->name('store');
    Route::put('/{id}', [PetugasController::class, 'update'])->name('update');
    Route::delete('/{id}', [PetugasController::class, 'destroy'])->name('destroy');
});

// RESTful CRUD Endpoints Master Data Spot Lokasi (FR06, FR11, FR12, FR13, FR14)
Route::prefix('admin/spots')->name('admin.spots.')->group(function (): void {
    Route::get('/', [SpotController::class, 'index'])->name('index');
    Route::post('/', [SpotController::class, 'store'])->name('store');
    Route::put('/{id}', [SpotController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [SpotController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

// Integrasi Model ML & Prediksi Big Data
Route::prefix('ml')->name('ml.')->group(function (): void {
    Route::get('/health', [PredictionController::class, 'health'])->name('health');
    Route::get('/predict/daily', [PredictionController::class, 'daily'])->name('predict.daily');
    Route::get('/predict/summary', [PredictionController::class, 'summary'])->name('predict.summary');
    Route::get('/predict/spot/{spotId}', [PredictionController::class, 'spot'])->whereNumber('spotId')->name('predict.spot');
    Route::get('/predict/titik', [PredictionController::class, 'titik'])->name('predict.titik');
    Route::get('/spots', [PredictionController::class, 'spots'])->name('spots');
});
