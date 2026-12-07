<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicCatalogApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::post('/payments/webhooks/sandbox', [PaymentController::class, 'webhook']);
    Route::get('/listings', [PublicCatalogApiController::class, 'index']);
    Route::get('/listings/{reference}', [PublicCatalogApiController::class, 'show'])->whereUlid('reference');
    Route::get('/categories', [PublicCatalogApiController::class, 'categories']);
    Route::get('/locations', [PublicCatalogApiController::class, 'locations']);
});
