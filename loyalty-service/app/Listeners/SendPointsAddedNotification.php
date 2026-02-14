<?php

namespace App\Listeners;

use App\Events\PointsAdded;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPointsAddedNotification
{
    use InteractsWithQueue;

    public function handle(PointsAdded $event): void
    {
        try {
            // Send notification about points being added
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.notification_service.url') . '/api/notifications', [
                'user_id' => $event->account->user_id,
                'type' => 'points_added',
                'title' => 'Points Added!',
                'message' => "Congratulations! {$event->points} points have been added to your account.",
                'data' => [
                    'points_added' => $event->points,
                    'total_points' => $event->account->points,
                    'level' => $event->account->level,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send points added notification', [
                'error' => $e->getMessage(),
                'user_id' => $event->account->user_id,
                'points_added' => $event->points,
            ]);
        }
    }
}