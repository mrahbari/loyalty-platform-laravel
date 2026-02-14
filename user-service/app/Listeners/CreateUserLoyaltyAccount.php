<?php

namespace App\Listeners;

use App\Events\UserCreated;
use App\Models\LoyaltyAccount;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use App\Services\EventPublisher;

class CreateUserLoyaltyAccount
{
    use InteractsWithQueue;

    private $eventPublisher;

    public function __construct(EventPublisher $eventPublisher)
    {
        $this->eventPublisher = $eventPublisher;
    }

    public function handle(UserCreated $event): void
    {
        // Publish event to message broker instead of direct HTTP call
        $this->eventPublisher->publish('user.created', [
            'user' => [
                'id' => $event->user->id,
                'name' => $event->user->name,
                'email' => $event->user->email,
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }
}