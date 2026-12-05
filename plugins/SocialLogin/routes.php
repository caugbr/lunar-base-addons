<?php

use Illuminate\Support\Facades\Route;
use Plugins\SocialLogin\Http\Controllers\AdminSettingsController;
use Plugins\SocialLogin\Http\Controllers\SocialAuthController;

// Rotas públicas do fluxo OAuth
Route::middleware(['web'])
    ->prefix('auth/social')
    ->name('social-login.')
    ->group(function () {
        Route::get('/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('redirect');
        Route::get('/{provider}/callback', [SocialAuthController::class, 'callback'])->name('callback');
    });

// Rotas administrativas de configuração
Route::middleware(['web', 'auth', 'permission:manage-settings'])
    ->prefix('admin/social-login')
    ->name('admin.social-login.')
    ->group(function () {
        Route::get('/', [AdminSettingsController::class, 'index'])->name('settings');
        Route::post('/', [AdminSettingsController::class, 'update'])->name('settings.update');
    });
