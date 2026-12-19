<?php

use App\Http\Controllers\Api\BookingApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/properties/{slug}/bootstrap', [BookingApiController::class, 'bootstrap']);
    Route::get('/properties/{slug}/availability', [BookingApiController::class, 'availability']);
    Route::post('/properties/{slug}/bookings', [BookingApiController::class, 'store']);
    Route::get('/bookings/{reference}', [BookingApiController::class, 'show']);
});
