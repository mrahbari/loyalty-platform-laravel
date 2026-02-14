<?php

namespace App\Listeners;

use App\Events\PointsAdded;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

class HandlePointsAdded
{
    use InteractsWithQueue;

    public function handle(PointsAdded $event): void
    {
        // Optionally notify other services about points addition
        try {
            // Example: Send notification to user service or analytics service
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.notification_service.url') . '/api/notifications', [
                'type' => 'points_added',
                'data' => [
                    'user_id' => $event->account->user_id,
                    'points_added' => $event->points,
                    'total_points' => $event->account->points,
                    'level' => $event->account->level,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to handle points added event for user: ' . $event->account->user_id, [
                'error' => $e->getMessage(),
                'user_id' => $event->account->user_id,
            ]);
        }
    }
}