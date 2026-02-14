<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class RateLimitMiddleware
{
    protected $maxAttempts = 60; // Max requests per minute
    protected $decayMinutes = 1;

    public function handle(Request $request, Closure $next): Response
    {
        $key = 'rate_limit:' . $request->ip();
        
        $attempts = Redis::get($key);
        
        if ($attempts && $attempts >= $this->maxAttempts) {
            return response()->json([
                'error' => 'Too many requests',
                'retry_after' => 60 // seconds
            ], 429);
        }
        
        // Increment the counter
        if (!$attempts) {
            Redis::setex($key, 60, 1); // Expire after 60 seconds
        } else {
            Redis::incr($key);
        }
        
        return $next($request);
    }
}