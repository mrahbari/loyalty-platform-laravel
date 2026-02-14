<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\MessageBroker\MessageBrokerInterface;
use App\Services\MessageBroker\RedisMessageBroker;

class MessageBrokerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MessageBrokerInterface::class, function ($app) {
            // Could be configured via environment variable to switch between implementations
            $brokerType = config('services.message_broker.type', 'redis');
            
            switch ($brokerType) {
                case 'kafka':
                    return new \App\Services\MessageBroker\KafkaMessageBroker();
                case 'redis':
                default:
                    return new RedisMessageBroker();
            }
        });
    }

    public function boot(): void
    {
        //
    }
}