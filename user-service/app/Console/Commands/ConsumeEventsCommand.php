<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EventConsumer;
use App\Services\MessageBroker\MessageBrokerInterface;

class ConsumeEventsCommand extends Command
{
    protected $signature = 'events:consume {--topic=events : Topic to consume from}';
    protected $description = 'Consume events from message broker';

    private $eventConsumer;
    private $messageBroker;

    public function __construct(EventConsumer $eventConsumer, MessageBrokerInterface $messageBroker)
    {
        parent::__construct();
        $this->eventConsumer = $eventConsumer;
        $this->messageBroker = $messageBroker;
    }

    public function handle(): void
    {
        $topic = $this->option('topic');
        
        $this->info("Starting event consumer for topic: {$topic}");
        
        // This would typically run indefinitely in production
        $this->messageBroker->consume($topic, function ($message, $headers) {
            $eventType = $message['event_type'] ?? null;
            $payload = $message['payload'] ?? [];
            
            if ($eventType) {
                $this->eventConsumer->processEvent($eventType, $payload);
            }
        });
    }
}