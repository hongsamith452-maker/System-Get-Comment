<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacebookWebhookController;
use Illuminate\Support\Facades\Route;

// ── Facebook Webhook (no CSRF — Facebook posts here) ─────────────────────────
Route::get('/facebook/webhook', [FacebookWebhookController::class, 'verify']);
Route::post('/facebook/webhook', [FacebookWebhookController::class, 'receive']);

// ── Stream control ────────────────────────────────────────────────────────────
Route::post('/stream/connect', [DashboardController::class, 'connectStream']);
Route::post('/stream/disconnect', [DashboardController::class, 'disconnectStream']);

// ── Live data endpoints (polled by dashboard JS every 5s) ────────────────────
Route::get('/comments', [DashboardController::class, 'apiComments']);
Route::get('/orders', [DashboardController::class, 'apiOrders']);
Route::get('/stats', [DashboardController::class, 'apiStats']);

// ── Order management ──────────────────────────────────────────────────────────
Route::patch('/orders/{order}/status', [DashboardController::class, 'updateStatus']);

// ── Testing without Facebook ──────────────────────────────────────────────────
Route::post('/test-comment', [DashboardController::class, 'testComment']);
