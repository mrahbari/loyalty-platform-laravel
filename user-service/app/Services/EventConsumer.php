<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\MessageBroker\MessageBrokerInterface;

class EventConsumer
{
    private $messageBroker;

    public function __construct(MessageBrokerInterface $messageBroker)
    {
        $this->messageBroker = $messageBroker;
    }

    public function processEvent(string $eventType, array $payload): void
    {
        switch ($eventType) {
            case 'user.created':
                $this->handleUserCreated($payload);
                break;
            case 'voucher.created':
                $this->handleVoucherCreated($payload);
                break;
            case 'voucher.redeemed':
                $this->handleVoucherRedeemed($payload);
                break;
            case 'voucher.expired':
                $this->handleVoucherExpired($payload);
                break;
            case 'points.added':
                $this->handlePointsAdded($payload);
                break;
            case 'points.deducted':
                $this->handlePointsDeducted($payload);
                break;
            default:
                Log::warning("Unknown event type received: {$eventType}");
                break;
        }
    }

    private function handleUserCreated(array $payload): void
    {
        // Notify loyalty service to create a loyalty account
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Correlation-ID' => $payload['correlation_id'] ?? uniqid(),
            ])->post(
                config('services.loyalty_service.url') . '/api/loyalty-accounts',
                [
                    'user_id' => $payload['user']['id'],
                    'points' => 0,
                ]
            );

            if (!$response->successful()) {
                Log::error('Failed to create loyalty account for user', [
                    'user_id' => $payload['user']['id'],
                    'response_status' => $response->status(),
                    'response_body' => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception in handleUserCreated: ' . $e->getMessage(), [
                'payload' => $payload,
            ]);
        }
    }

    private function handleVoucherRedeemed(array $payload): void
    {
        // Notify loyalty service to add points
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Correlation-ID' => $payload['correlation_id'] ?? uniqid(),
            ])->post(
                config('services.loyalty_service.url') . "/api/loyalty-accounts/{$payload['voucher']['user_id']}/add-points",
                [
                    'points' => $payload['voucher']['points'],
                ]
            );

            if (!$response->successful()) {
                Log::error('Failed to add points for voucher redemption', [
                    'voucher_id' => $payload['voucher']['id'],
                    'user_id' => $payload['voucher']['user_id'],
                    'response_status' => $response->status(),
                    'response_body' => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception in handleVoucherRedeemed: ' . $e->getMessage(), [
                'payload' => $payload,
            ]);
        }
    }

    // Additional handlers would be implemented similarly
    private function handleVoucherCreated(array $payload): void {}
    private function handleVoucherExpired(array $payload): void {}
    private function handlePointsAdded(array $payload): void {}
    private function handlePointsDeducted(array $payload): void {}
}