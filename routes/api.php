<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HoldController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WebhookController;

// 1. Create a Hold (Reserve Stock)
Route::post('/holds', [HoldController::class, 'store']);

// 2. Convert Hold to Order
Route::post('/orders', [OrderController::class, 'store']);

// 3. Payment Webhook
Route::post('/payments/webhook', WebhookController::class);