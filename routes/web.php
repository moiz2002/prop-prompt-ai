<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PropertyController;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
Route::get('/properties/status/{jobId}', [PropertyController::class, 'statusCheck'])->name('properties.status');
Route::get('/properties/search', [PropertyController::class, 'search'])
    ->middleware('throttle:5,1')
    ->name('properties.search');
