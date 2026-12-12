<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\IntegrationWebhookController;
use App\Http\Controllers\Api\PatientApiController;
use App\Http\Controllers\Api\VisitApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/token', AuthTokenController::class)->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('user', fn (Request $request) => $request->user());

        Route::get('patients', [PatientApiController::class, 'index'])->middleware('abilities:patients:read');
        Route::get('patients/{patient}', [PatientApiController::class, 'show'])->middleware('abilities:patients:read');

        Route::get('visits/{visit}', [VisitApiController::class, 'show'])->middleware('abilities:visits:read');

        Route::post('webhooks/integration', [IntegrationWebhookController::class, 'handle'])
            ->middleware('abilities:integrations:write');
    });
});