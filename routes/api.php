<?php

use App\Http\Controllers\Api\ShowController;
use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

// Shows
Route::get('/shows', [ShowController::class, 'index']);
Route::get('/shows/{id}', [ShowController::class, 'show'])->whereNumber('id');

// Events
Route::get('/events/{id}', [EventController::class, 'show'])->whereNumber('id');
Route::post('/events/{id}/reserve', [EventController::class, 'reserve'])->whereNumber('id');
