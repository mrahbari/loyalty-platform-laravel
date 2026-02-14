<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MetricsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        $response = $next($request);
        
        $duration = (microtime(true) - $startTime) * 1000; // Convert to milliseconds
        
        // Collect metrics
        $this->recordMetric(
            'http_request_duration_milliseconds',
            $duration,
            [
                'method' => $request->method(),
                'route' => $request->route()?->getName() ?: Str::slug($request->path()),
                'status_code' => $response->getStatusCode(),
                'service' => config('app.name', 'unknown')
            ]
        );
        
        $this->recordMetric(
            'http_requests_total',
            1,
            [
                'method' => $request->method(),
                'route' => $request->route()?->getName() ?: Str::slug($request->path()),
                'status_code' => $response->getStatusCode(),
                'service' => config('app.name', 'unknown')
            ]
        );
        
        return $response;
    }
    
    private function recordMetric(string $metricName, float $value, array $labels = []): void
    {
        // Create a unique key for this metric
        $labelString = '';
        if (!empty($labels)) {
            $labelPairs = [];
            foreach ($labels as $key => $val) {
                $labelPairs[] = "{$key}=\"{$val}\"";
            }
            $labelString = '{' . implode(',', $labelPairs) . '}';
        }
        
        $metricKey = "metrics:{$metricName}{$labelString}";
        $timestamp = time();
        
        // Store in Redis with expiry
        Redis::zadd($metricKey, $timestamp, json_encode(['value' => $value, 'timestamp' => $timestamp]));
        Redis::expire($metricKey, 3600); // Keep metrics for 1 hour
    }
}