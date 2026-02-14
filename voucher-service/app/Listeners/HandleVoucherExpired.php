<?php

namespace App\Listeners;

use App\Events\VoucherExpired;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

class HandleVoucherExpired
{
    use InteractsWithQueue;

    public function handle(VoucherExpired $event): void
    {
        // Optionally notify other services about the voucher expiration
        try {
            // Example: Send notification to analytics service
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.analytics_service.url') . '/api/analytics/events', [
                'type' => 'voucher_expired',
                'data' => [
                    'voucher_id' => $event->voucher->id,
                    'user_id' => $event->voucher->user_id,
                    'points' => $event->voucher->points,
                    'created_at' => $event->voucher->created_at,
                    'expires_at' => $event->voucher->expires_at,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to handle voucher expired event: ' . $event->voucher->id, [
                'error' => $e->getMessage(),
                'voucher_id' => $event->voucher->id,
            ]);
        }
    }
}