<?php

namespace App\Services\MessageBroker;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class RedisMessageBroker implements MessageBrokerInterface
{
    public function publish(string $topic, array $message, array $headers = []): bool
    {
        try {
            // Add timestamp and correlation ID if not present
            $message['timestamp'] = now()->toISOString();
            $message['correlation_id'] = $headers['correlation_id'] ?? uniqid();
            
            $payload = json_encode([
                'topic' => $topic,
                'message' => $message,
                'headers' => $headers,
                'published_at' => now()->toISOString(),
            ]);

            // Push to Redis list for this topic
            Redis::lpush("topic:{$topic}", $payload);
            
            Log::info("Published message to topic: {$topic}", ['message' => $message]);
            
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to publish message to topic: {$topic}", [
                'error' => $e->getMessage(),
                'message' => $message,
            ]);
            return false;
        }
    }

    public function subscribe(string $topic, callable $callback): void
    {
        // For Redis implementation, we'll use a polling approach
        // In a real Kafka implementation, this would be a proper subscription
        $this->consume($topic, $callback);
    }

    public function consume(string $topic, callable $callback): void
    {
        // Poll for messages in the topic queue
        $key = "topic:{$topic}";
        
        while (true) {
            try {
                // Block for up to 5 seconds waiting for a message
                $rawMessage = Redis::brpop([$key], 5);
                
                if ($rawMessage) {
                    $messageData = json_decode($rawMessage[1], true);
                    
                    if ($messageData) {
                        $callback($messageData['message'], $messageData['headers'] ?? []);
                    }
                }
            } catch (\Exception $e) {
                Log::error("Error consuming message from topic: {$topic}", [
                    'error' => $e->getMessage(),
                ]);
                
                // Sleep briefly before continuing to avoid tight loop
                usleep(100000); // 0.1 seconds
            }
        }
    }
}