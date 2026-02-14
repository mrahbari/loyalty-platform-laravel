<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ConfigValidator
{
    public function validateRequiredConfigs(): array
    {
        $requiredConfigs = [
            'DB_HOST',
            'DB_DATABASE',
            'DB_USERNAME',
            'REDIS_HOST',
            'APP_KEY',
        ];
        
        $missingConfigs = [];
        
        foreach ($requiredConfigs as $config) {
            if (empty(env($config))) {
                $missingConfigs[] = $config;
            }
        }
        
        if (!empty($missingConfigs)) {
            Log::error('Missing required configuration values', ['missing_configs' => $missingConfigs]);
        }
        
        return $missingConfigs;
    }
    
    public function validateDatabaseConnection(): bool
    {
        try {
            \DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            Log::error('Database connection validation failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    public function validateRedisConnection(): bool
    {
        try {
            \Redis::ping();
            return true;
        } catch (\Exception $e) {
            Log::error('Redis connection validation failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    public function validateAll(): array
    {
        $results = [
            'missing_configs' => $this->validateRequiredConfigs(),
            'database_connection' => $this->validateDatabaseConnection(),
            'redis_connection' => $this->validateRedisConnection(),
        ];
        
        return $results;
    }
}