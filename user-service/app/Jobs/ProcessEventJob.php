<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $backoff = [1, 2, 5, 10, 20]; // Exponential backoff

    protected $eventType;
    protected $payload;

    public function __construct(string $eventType, array $payload)
    {
        $this->eventType = $eventType;
        $this->payload = $payload;
    }

    public function handle(): void
    {
        // Determine which service to notify based on event type
        switch ($this->eventType) {
            case 'user.created':
                $this->handleUserCreated();
                break;
            case 'voucher.created':
                $this->handleVoucherCreated();
                break;
            case 'voucher.redeemed':
                $this->handleVoucherRedeemed();
                break;
            case 'voucher.expired':
                $this->handleVoucherExpired();
                break;
            case 'points.added':
                $this->handlePointsAdded();
                break;
            case 'points.deducted':
                $this->handlePointsDeducted();
                break;
            default:
                Log::warning("Unknown event type: {$this->eventType}");
                break;
        }
    }

    private function handleUserCreated(): void
    {
        // Notify loyalty service to create a loyalty account
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Correlation-ID' => $this->payload['correlation_id'],
        ])->post(
            config('services.loyalty_service.url') . '/api/loyalty-accounts',
            [
                'user_id' => $this->payload['user']['id'],
                'points' => 0,
            ]
        );

        if (!$response->successful()) {
            Log::error('Failed to create loyalty account for user', [
                'user_id' => $this->payload['user']['id'],
                'response_status' => $response->status(),
                'response_body' => $response->body(),
            ]);
            
            // Throw exception to trigger retry mechanism
            throw new \Exception('Failed to create loyalty account');
        }
    }

    private function handleVoucherRedeemed(): void
    {
        // Notify loyalty service to add points
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Correlation-ID' => $this->payload['correlation_id'],
        ])->post(
            config('services.loyalty_service.url') . "/api/loyalty-accounts/{$this->payload['voucher']['user_id']}/add-points",
            [
                'points' => $this->payload['voucher']['points'],
            ]
        );

        if (!$response->successful()) {
            Log::error('Failed to add points for voucher redemption', [
                'voucher_id' => $this->payload['voucher']['id'],
                'user_id' => $this->payload['voucher']['user_id'],
                'response_status' => $response->status(),
                'response_body' => $response->body(),
            ]);
            
            // Throw exception to trigger retry mechanism
            throw new \Exception('Failed to add points for voucher redemption');
        }
    }

    public function failed(\Throwable $exception): void
    {
        // Log the failure and potentially send to a dead letter queue
        Log::error('Event processing failed', [
            'event_type' => $this->eventType,
            'payload' => $this->payload,
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);

        // In a production system, you might want to store failed events in a dead letter queue
        // for manual processing later
    }
}