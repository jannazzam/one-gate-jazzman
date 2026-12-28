<?php

declare(strict_types=1);

use App\Http\Controllers\Api\SsoExchangeController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SSO API Routes
|--------------------------------------------------------------------------
|
| Server-to-server SSO endpoints (prefixed automatically with /api).
|
*/
Route::prefix('sso')
    ->name('api.sso.')
    ->middleware(ForceJsonResponse::class)
    ->group(function (): void {
        Route::post('/exchange', [SsoExchangeController::class, 'exchange'])
            ->middleware('throttle:sso-exchange')
            ->name('exchange');
    });
