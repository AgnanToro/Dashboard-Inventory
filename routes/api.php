<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SparePartUsageController;
use App\Http\Controllers\SparePartController;

// API untuk record usage
Route::post('/spare-parts/usage/record', [SparePartUsageController::class, 'recordUsage']);

// API untuk dashboard
Route::get('/spare-parts', [SparePartController::class, 'index']);
Route::get('/machines', [SparePartController::class, 'machines']);
Route::get('/categories', [SparePartController::class, 'categories']);
Route::get('/rekap-penggunaan', [SparePartController::class, 'rekapPenggunaan']);
