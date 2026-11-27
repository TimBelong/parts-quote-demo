<?php

use App\Http\Controllers\Api\PartController;
use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Middleware\VerifyPaymentSignature;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1')->group(function () {
    Route::get('/parts', [PartController::class, 'index']);
    Route::post('/quotes/calculate', [QuoteController::class, 'calculate']);
    Route::post('/quotes', [QuoteController::class, 'store'])->middleware('throttle:10,1,quotes');
    Route::get('/quotes/{quote}', [QuoteController::class, 'show']);
});

Route::post('/payments/callback', PaymentCallbackController::class)
    ->middleware(VerifyPaymentSignature::class);
