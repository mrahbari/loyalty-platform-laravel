<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TraceRequestsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Generate or extract trace ID
        $traceId = $request->header('X-Trace-ID') ?: Str::uuid()->toString();
        $spanId = Str::uuid()->toString();
        
        // Add trace headers to request
        $request->headers->set('X-Trace-ID', $traceId);
        $request->headers->set('X-Span-ID', $spanId);
        
        // Log the incoming request
        \Log::info('Request received', [
            'trace_id' => $traceId,
            'span_id' => $spanId,
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'client_ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
        
        // Process the request
        $response = $next($request);
        
        // Log the response
        \Log::info('Response sent', [
            'trace_id' => $traceId,
            'span_id' => $spanId,
            'status_code' => $response->getStatusCode(),
            'response_time' => (microtime(true) - LARAVEL_START) * 1000, // ms
        ]);
        
        // Add trace headers to response
        $response->headers->set('X-Trace-ID', $traceId);
        $response->headers->set('X-Span-ID', $spanId);
        
        return $response;
    }
}