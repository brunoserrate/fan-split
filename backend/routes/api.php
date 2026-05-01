<?php

use App\Http\Controllers\CollectiveController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TierController;
use Illuminate\Support\Facades\Route;

Route::post('/collectives', [CollectiveController::class, 'store']);
Route::get('/collectives/{id}', [CollectiveController::class, 'show']);
Route::get('/collectives/{id}/tiers', [TierController::class, 'index']);
Route::post('/collectives/{id}/tiers', [TierController::class, 'store']);
Route::get('/profiles/{wallet}', [ProfileController::class, 'show']);
Route::patch('/profiles/{wallet}', [ProfileController::class, 'update']);
Route::get('/subscriptions/{wallet}', [SubscriptionController::class, 'index']);
