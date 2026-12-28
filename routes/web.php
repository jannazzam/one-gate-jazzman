<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Sso\SsoAuthorizeController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::prefix('sso')->name('sso.')->group(function (): void {
    Route::get('/authorize', [SsoAuthorizeController::class, 'authorize'])->name('authorize');
    Route::get('/launch/{project:slug}', [SsoAuthorizeController::class, 'launch'])
        ->middleware('auth')
        ->name('launch');
    Route::get('/logout', [SsoAuthorizeController::class, 'logout'])->name('logout');
});

if (config('crud.auth.routes_enabled', true)) {
    require __DIR__.'/auth.php';
}

if (app()->isLocal()) {
    Route::view('/_components', 'dev.components')->name('dev.components');
}
