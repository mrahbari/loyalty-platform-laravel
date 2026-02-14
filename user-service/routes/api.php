<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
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
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::get('/users/{id}/status', [UserController::class, 'status']);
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