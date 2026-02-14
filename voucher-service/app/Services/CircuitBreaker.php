<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CircuitBreaker
{
    private $failureThreshold;
    private $timeout;
    private $cachePrefix;

    public function __construct($failureThreshold = 5, $timeout = 60)
    {
        $this->failureThreshold = $failureThreshold;
        $this->timeout = $timeout;
        $this->cachePrefix = 'circuit_breaker_';
    }

    public function call($operation, ...$args)
    {
        $key = $this->cachePrefix . md5(serialize([$operation, $args]));
        
        // Check if circuit is open
        if ($this->isOpen($key)) {
            if ($this->shouldTryReset($key)) {
                // Half-open state - allow one request to test if service is back
                $this->setState($key, 'half_open');
                try {
                    $result = call_user_func_array($operation, $args);
                    $this->close($key);
                    return $result;
                } catch (\Exception $e) {
                    $this->open($key);
                    throw $e;
                }
            } else {
                throw new \Exception('Circuit breaker is OPEN');
            }
        }

        try {
            $result = call_user_func_array($operation, $args);
            $this->resetFailures($key);
            return $result;
        } catch (\Exception $e) {
            $this->recordFailure($key);
            if ($this->getFailureCount($key) >= $this->failureThreshold) {
                $this->open($key);
            }
            throw $e;
        }
    }

    private function isOpen($key)
    {
        return Cache::get($key . '_state') === 'open';
    }

    private function setState($key, $state)
    {
        Cache::put($key . '_state', $state, $this->timeout);
    }

    private function getFailureCount($key)
    {
        return Cache::get($key . '_failures', 0);
    }

    private function recordFailure($key)
    {
        $count = $this->getFailureCount($key);
        Cache::put($key . '_failures', $count + 1, $this->timeout);
    }

    private function resetFailures($key)
    {
        Cache::forget($key . '_failures');
    }

    private function open($key)
    {
        $this->setState($key, 'open');
        Log::warning('Circuit breaker opened for key: ' . $key);
    }

    private function close($key)
    {
        $this->setState($key, 'closed');
        $this->resetFailures($key);
        Log::info('Circuit breaker closed for key: ' . $key);
    }

    private function shouldTryReset($key)
    {
        $lastFailureTime = Cache::get($key . '_last_failure_time');
        return $lastFailureTime && (time() - $lastFailureTime) > $this->timeout;
    }
}