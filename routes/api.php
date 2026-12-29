<?php

use App\Http\Controllers\Api\V1\LicenseActivationController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('licenses')->name('api.v1.licenses.')->middleware('throttle:10,1')->group(function (): void {
        Route::post('/activate', [LicenseActivationController::class, 'activate'])->name('activate');
        Route::post('/heartbeat', [LicenseActivationController::class, 'heartbeat'])->name('heartbeat');
        Route::post('/deactivate', [LicenseActivationController::class, 'deactivate'])->name('deactivate');
    });

    Route::get('/health', static function () {
        return response()->json([
            'status' => 'ok',
            'service' => 'degnanfsoft-unlock-platform',
            'version' => '0.1.0-dev',
        ]);
    })->name('api.v1.health');

    Route::get('/ready', static function () {
        try {
            DB::connection()->getPdo();

            return response()->json([
                'status' => 'ready',
                'checks' => [
                    'database' => 'ok',
                ],
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'not_ready',
                'checks' => [
                    'database' => 'unavailable',
                ],
            ], 503);
        }
    })->name('api.v1.ready');
});
