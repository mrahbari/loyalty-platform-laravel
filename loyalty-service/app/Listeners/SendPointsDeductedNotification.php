<?php

namespace App\Listeners;

use App\Events\PointsDeducted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPointsDeductedNotification
{
    use InteractsWithQueue;

    public function handle(PointsDeducted $event): void
    {
        try {
            // Send notification about points being deducted
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.notification_service.url') . '/api/notifications', [
                'user_id' => $event->account->user_id,
                'type' => 'points_deducted',
                'title' => 'Points Deducted',
                'message' => "{$event->points} points have been deducted from your account.",
                'data' => [
                    'points_deducted' => $event->points,
                    'total_points' => $event->account->points,
                    'level' => $event->account->level,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send points deducted notification', [
                'error' => $e->getMessage(),
                'user_id' => $event->account->user_id,
                'points_deducted' => $event->points,
            ]);
        }
    }
}