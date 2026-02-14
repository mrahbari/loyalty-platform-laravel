<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\HealthCheckController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('api')->group(function () {
    Route::get('/loyalty-accounts', [LoyaltyController::class, 'index']);
    Route::post('/loyalty-accounts', [LoyaltyController::class, 'store']);
    Route::get('/loyalty-accounts/{id}', [LoyaltyController::class, 'show']);
    Route::put('/loyalty-accounts/{id}', [LoyaltyController::class, 'update']);
    Route::delete('/loyalty-accounts/{id}', [LoyaltyController::class, 'destroy']);
    Route::get('/loyalty-accounts/{id}/track', [LoyaltyController::class, 'trackPoints']);
    Route::post('/loyalty-accounts/{id}/add-points', [LoyaltyController::class, 'addPoints']);
    Route::post('/loyalty-accounts/{id}/deduct-points', [LoyaltyController::class, 'deductPoints']);
});

// Health check endpoints
Route::get('/health', [HealthCheckController::class, 'health']);
Route::get('/ready', [HealthCheckController::class, 'ready']);

// Metrics endpoint
Route::get('/metrics', function () {
    // Return metrics in Prometheus format
    $metrics = \Redis::keys('metrics:*');
    $output = [];
    
    foreach ($metrics as $metricKey) {
        $values = \Redis::zrange($metricKey, 0, -1);
        foreach ($values as $value) {
            $data = json_decode($value, true);
            $output[] = "# HELP custom_metric A custom metric\n# TYPE custom_metric gauge\n{$metricKey} {$data['value']}\n";
        }
    }
    
    return response(implode("\n", $output))->header('Content-Type', 'text/plain');
});