<?php

use App\Modules\Identity\Http\Controllers\Api\V1\TokenAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function () {

    Route::post('/register', [TokenAuthController::class, 'register'])
        ->middleware('throttle:3,1')
        ->name('auth.register');

    Route::post('/login', [TokenAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/logout', [TokenAuthController::class, 'logout'])
            ->name('auth.logout');

        Route::get('/me', [TokenAuthController::class, 'me'])
            ->name('auth.me');

    });

});