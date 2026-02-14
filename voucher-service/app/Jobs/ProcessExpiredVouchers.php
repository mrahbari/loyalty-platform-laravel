<?php

namespace App\Jobs;

use App\Models\Voucher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessExpiredVouchers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Log::info('Starting process to expire vouchers');

        // Find all vouchers that have expired but not yet marked as expired
        $expiredVouchers = Voucher::where('status', 'active')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expiredVouchers as $voucher) {
            try {
                // Update the voucher status to expired
                $voucher->update(['status' => 'expired']);

                // Emit voucher.expired event
                event(new \App\Events\VoucherExpired($voucher));
                
                Log::info("Voucher {$voucher->id} marked as expired");
            } catch (\Exception $e) {
                Log::error("Failed to expire voucher {$voucher->id}: " . $e->getMessage());
                
                // Requeue the job for this specific voucher
                dispatch(new self())->delay(now()->addMinutes(5));
            }
        }

        Log::info('Finished processing expired vouchers');
    }
}