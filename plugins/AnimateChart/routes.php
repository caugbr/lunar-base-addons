<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Plugins\AnimateChart\Http\Controllers\AnimationKeyframeController;

Route::middleware(['web'])
    ->prefix('animate-chart')
    ->name('animate-chart.')
    ->group(function () {
        Route::post('keyframes', [AnimationKeyframeController::class, 'keyframes'])
            ->middleware('throttle:30,1')
            ->withoutMiddleware([ValidateCsrfToken::class])
            ->name('keyframes');
    });
