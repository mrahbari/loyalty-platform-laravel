<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function sendNotification(array $data): ?Notification
    {
        try {
            $notification = Notification::create([
                'user_id' => $data['user_id'] ?? null,
                'type' => $data['type'] ?? 'general',
                'title' => $data['title'] ?? 'Notification',
                'message' => $data['message'] ?? 'You have a new notification',
                'data' => $data['data'] ?? [],
            ]);

            return $notification;
        } catch (\Exception $e) {
            Log::error('Failed to send notification', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            
            return null;
        }
    }

    public function sendBulkNotifications(array $notifications): array
    {
        $results = [];
        
        foreach ($notifications as $notificationData) {
            $results[] = $this->sendNotification($notificationData);
        }
        
        return $results;
    }

    public function sendUserNotification(int $userId, string $type, string $title, string $message, array $data = []): ?Notification
    {
        return $this->sendNotification([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);
    }
}