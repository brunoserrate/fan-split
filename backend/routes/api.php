<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectiveController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SocialiteController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TierController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/nonce', [AuthController::class, 'generateNonce']);
Route::post('/auth/verify', [AuthController::class, 'verifySignature']);

Route::get('/auth/google', [SocialiteController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [SocialiteController::class, 'handleGoogleCallback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);

    Route::get('/collectives', [CollectiveController::class, 'index']);
    Route::post('/collectives', [CollectiveController::class, 'store']);
    Route::get('/collectives/{id}', [CollectiveController::class, 'show']);
    Route::put('/collectives/{id}', [CollectiveController::class, 'update']);
    Route::post('/collectives/{id}/members', [CollectiveController::class, 'addMember']);
    Route::delete('/collectives/{id}/members/{memberId}', [CollectiveController::class, 'removeMember']);
    Route::put('/collectives/{id}/splits', [CollectiveController::class, 'updateSplits']);

    Route::get('/collectives/{id}/tiers', [TierController::class, 'index']);
    Route::post('/collectives/{id}/tiers', [TierController::class, 'store']);
    Route::put('/collectives/{id}/tiers/{tierId}', [TierController::class, 'update']);
    Route::delete('/collectives/{id}/tiers/{tierId}', [TierController::class, 'destroy']);

    Route::get('/subscriptions', [SubscriptionController::class, 'index']);
    Route::post('/subscriptions', [SubscriptionController::class, 'store']);
    Route::get('/subscriptions/{subscriptionId}/verify', [SubscriptionController::class, 'verify']);
});
