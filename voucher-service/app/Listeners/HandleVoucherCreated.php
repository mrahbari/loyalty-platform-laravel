<?php

namespace App\Listeners;

use App\Events\VoucherCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

class HandleVoucherCreated
{
    use InteractsWithQueue;

    public function handle(VoucherCreated $event): void
    {
        // Optionally notify other services about the voucher creation
        try {
            // Example: Send notification to loyalty service to track voucher issuance
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.notification_service.url') . '/api/notifications', [
                'type' => 'voucher_created',
                'data' => [
                    'voucher_id' => $event->voucher->id,
                    'user_id' => $event->voucher->user_id,
                    'points' => $event->voucher->points,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to handle voucher created event: ' . $event->voucher->id, [
                'error' => $e->getMessage(),
                'voucher_id' => $event->voucher->id,
            ]);
        }
    }
}