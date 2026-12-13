<?php

use App\Http\Controllers\MiniAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MiniAppController::class, 'index']);
Route::get('/api/draws', [MiniAppController::class, 'draws'])->middleware('throttle:60,1');
Route::post('/api/draws/{draw}/join', [MiniAppController::class, 'join'])->middleware('throttle:20,1');
