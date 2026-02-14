<?php

namespace App\Services\MessageBroker;

interface MessageBrokerInterface
{
    public function publish(string $topic, array $message, array $headers = []): bool;
    public function subscribe(string $topic, callable $callback): void;
    public function consume(string $topic, callable $callback): void;
}