<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\SsoClientController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SsoClientController::class, 'redirect'])->name('login');
});

Route::get('/sso/callback', [SsoClientController::class, 'callback'])->name('sso.callback');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SsoClientController::class, 'logout'])->name('logout');
});
