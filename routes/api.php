<?php

use App\Http\Controllers\Auth\JwtAuthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware(['throttle:10,1'])->group(function () {
        Route::post('login', [JwtAuthController::class, 'login']);
        Route::post('refresh', [JwtAuthController::class, 'refresh']);
    });

    Route::middleware([AuthenticateJwt::class, 'throttle:60,1'])->group(function () {
        Route::get('me', [JwtAuthController::class, 'me']);
        Route::post('logout', [JwtAuthController::class, 'logout']);
        Route::post('logout-all', [JwtAuthController::class, 'logoutAll']);
        Route::post('logout-session', [JwtAuthController::class, 'logoutSession']);
    });
});
