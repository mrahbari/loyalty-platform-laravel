<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VoucherController;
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
    Route::get('/vouchers', [VoucherController::class, 'index']);
    Route::post('/vouchers', [VoucherController::class, 'store']);
    Route::get('/vouchers/{id}', [VoucherController::class, 'show']);
    Route::put('/vouchers/{id}', [VoucherController::class, 'update']);
    Route::delete('/vouchers/{id}', [VoucherController::class, 'destroy']);
    Route::post('/vouchers/{id}/redeem', [VoucherController::class, 'redeem']);
    Route::post('/vouchers/{id}/expire', [VoucherController::class, 'expire']);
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