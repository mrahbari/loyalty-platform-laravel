<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CrossServiceCommunicator
{
    public function sendToService(string $serviceName, string $endpoint, array $data, string $method = 'POST'): ?array
    {
        $baseUrl = config("services.{$serviceName}.url");
        
        if (!$baseUrl) {
            Log::error("Base URL not configured for service: {$serviceName}");
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Correlation-ID' => app('request')->header('X-Correlation-ID') ?? uniqid(),
            ])->timeout(30)->{$method}("{$baseUrl}{$endpoint}", $data);

            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error("Failed to communicate with {$serviceName}", [
                    'endpoint' => "{$baseUrl}{$endpoint}",
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'data' => $data,
                ]);
                
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Exception communicating with {$serviceName}: " . $e->getMessage(), [
                'endpoint' => "{$baseUrl}{$endpoint}",
                'exception' => $e->getMessage(),
                'data' => $data,
            ]);
            
            return null;
        }
    }
}