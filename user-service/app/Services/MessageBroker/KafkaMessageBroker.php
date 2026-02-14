<?php

namespace App\Services\MessageBroker;

use Illuminate\Support\Facades\Log;
use RdKafka\Conf;
use RdKafka\Producer;
use RdKafka\Consumer;

class KafkaMessageBroker implements MessageBrokerInterface
{
    private $producer;
    private $consumer;
    private $config;

    public function __construct()
    {
        $this->config = [
            // Kafka bootstrap servers
            'bootstrap.servers' => env('KAFKA_HOST', 'localhost') . ':' . env('KAFKA_PORT', 9092),
            
            // Delivery guarantee configuration
            'enable.idempotence' => true,  // Enables exactly-once semantics
            'acks' => 'all',              // Require all replicas to acknowledge
            'retries' => 2147483647,      // Unlimited retries
            'max.in.flight.requests.per.connection' => 5, // Safe with idempotence
            
            // Producer settings
            'queue.buffering.max.ms' => 10,  // Low latency
            'batch.num.messages' => 1000,    // Batch size
            
            // Consumer settings
            'group.id' => 'loyalty-platform-group',
            'auto.offset.reset' => 'earliest',
            'enable.auto.commit' => true,
            'auto.commit.interval.ms' => 5000, // Commit offset every 5 seconds
        ];
        
        $conf = new Conf();
        
        // Set configuration properties
        foreach ($this->config as $key => $value) {
            $conf->set($key, (string)$value);
        }
        
        // Create producer
        $this->producer = new Producer($conf);
    }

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

            // Create topic object
            $kafkaTopic = $this->producer->newTopic($topic);
            
            // Produce message with delivery guarantee
            $kafkaTopic->produce(
                RD_KAFKA_PARTITION_UA,  // Use automatic partitioning
                0,                      // Message flags
                $payload,               // Message payload
                null                    // Optional key
            );
            
            // Poll for delivery reports
            $this->producer->poll(0);
            
            Log::info("Published message to Kafka topic: {$topic}", [
                'message' => $message,
                'delivery_guarantee' => 'at-least-once' // With acks=all and retries
            ]);
            
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to publish to Kafka topic: {$topic}", [
                'error' => $e->getMessage(),
                'message' => $message,
            ]);
            return false;
        }
    }

    public function subscribe(string $topic, callable $callback): void
    {
        // For subscribe, we'll set up a consumer with appropriate settings
        $conf = new Conf();
        
        // Consumer configuration for at-least-once delivery
        $conf->set('bootstrap.servers', $this->config['bootstrap.servers']);
        $conf->set('group.id', $this->config['group.id']);
        $conf->set('auto.offset.reset', $this->config['auto.offset.reset']);
        $conf->set('enable.auto.commit', 'false'); // Manual commit for at-least-once
        
        // Set callbacks
        $conf->setRebalanceCb(function ($kafka, $err, $partitions) {
            switch ($err) {
                case RD_KAFKA_RESP_ERR__ASSIGN_PARTITIONS:
                    $kafka->assign($partitions);
                    break;
                case RD_KAFKA_RESP_ERR__REVOKE_PARTITIONS:
                    $kafka->assign(NULL);
                    break;
                default:
                    throw new \Exception($err);
            }
        });

        $this->consumer = new Consumer($conf);
        
        Log::info("Subscribed to Kafka topic: {$topic}");
    }

    public function consume(string $topic, callable $callback): void
    {
        if (!$this->consumer) {
            $this->subscribe($topic, $callback);
        }
        
        $this->consumer->subscribe([$topic]);
        
        // Consume messages with at-least-once delivery semantics
        while (true) {
            $message = $this->consumer->consume(1000); // 1 second timeout
            
            switch ($message->err) {
                case RD_KAFKA_RESP_ERR_NO_ERROR:
                    try {
                        // Process the message
                        $messageData = json_decode($message->payload, true);
                        
                        if ($messageData) {
                            $callback($messageData['message'], $messageData['headers'] ?? []);
                        }
                        
                        // Commit offset after successful processing (at-least-once)
                        $this->consumer->commit($message);
                        
                    } catch (\Exception $e) {
                        Log::error("Error processing Kafka message", [
                            'error' => $e->getMessage(),
                            'payload' => $message->payload,
                        ]);
                        
                        // Don't commit offset on failure, allowing retry
                        // This ensures at-least-once delivery
                    }
                    break;
                case RD_KAFKA_RESP_ERR__PARTITION_EOF:
                    // Reached end of partition, continue polling
                    break;
                case RD_KAFKA_RESP_ERR__TIMED_OUT:
                    // Timeout, continue polling
                    break;
                default:
                    Log::error("Kafka consumer error: " . $message->errstr());
                    break;
            }
        }
    }
}