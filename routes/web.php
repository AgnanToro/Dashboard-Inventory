<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SparePartController;

Route::get('/', function () {
    return view('dashboard');
});

Route::get('/dashboard', function () {
    return view('dashboard');
});

Route::get('/rekap', function () {
    return view('rekap');
});

Route::get('/export-excel', [SparePartController::class, 'exportExcel']);
