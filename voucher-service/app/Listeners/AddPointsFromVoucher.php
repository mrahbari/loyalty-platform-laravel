<?php

namespace App\Listeners;

use App\Events\VoucherRedeemed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

class AddPointsFromVoucher
{
    use InteractsWithQueue;

    public function handle(VoucherRedeemed $event): void
    {
        // Call the loyalty service to add points when a voucher is redeemed
        try {
            $voucher = $event->voucher;
            
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(
                config('services.loyalty_service.url') . "/api/loyalty-accounts/{$voucher->user_id}/add-points", 
                [
                    'points' => $voucher->points,
                ]
            );
        } catch (\Exception $e) {
            \Log::error('Failed to add points from voucher redemption: ' . $event->voucher->id, [
                'error' => $e->getMessage(),
                'voucher_id' => $event->voucher->id,
                'user_id' => $event->voucher->user_id,
            ]);
            // Requeue the job or handle the error appropriately
            $this->release(30); // Retry after 30 seconds
        }
    }
}