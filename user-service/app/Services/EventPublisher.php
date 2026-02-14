<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\ProcessEventJob;
use App\Services\MessageBroker\MessageBrokerInterface;

class EventPublisher
{
    private $messageBroker;

    public function __construct(MessageBrokerInterface $messageBroker)
    {
        $this->messageBroker = $messageBroker;
    }

    public function publish(string $eventType, array $payload): void
    {
        // Add correlation ID if not present
        $payload['correlation_id'] = $payload['correlation_id'] ?? uniqid();
        $payload['timestamp'] = now()->toISOString();
        
        // Publish to message broker
        $success = $this->messageBroker->publish('events', [
            'event_type' => $eventType,
            'payload' => $payload,
        ]);

        if (!$success) {
            Log::error("Failed to publish event to message broker", [
                'event_type' => $eventType,
                'payload' => $payload,
            ]);
            
            // Fallback to queue if message broker fails
            ProcessEventJob::dispatch($eventType, $payload);
        }
    }
}