<?php

namespace App\Services;

use App\Models\MobileDeviceToken;
use App\Models\SystemNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    /**
     * Dispatch a push notification to all active mobile devices registered for the recipient.
     * Gracefully no-ops when FCM credentials are not configured (local polling still delivers alerts).
     */
    public static function dispatchForSystemNotification(SystemNotification $notification): void
    {
        $fcmKey = (string) config('services.fcm.server_key', env('FCM_SERVER_KEY', ''));
        if ($fcmKey === '') {
            return;
        }

        $tokens = MobileDeviceToken::query()
            ->where('user_id', $notification->user_id)
            ->where('is_active', true)
            ->pluck('token')
            ->all();

        if (empty($tokens)) {
            return;
        }

        try {
            $payload = [
                'registration_ids' => $tokens,
                'priority' => $notification->severity === 'critical' ? 'high' : 'normal',
                'notification' => [
                    'title' => $notification->title,
                    'body' => $notification->message,
                    'sound' => 'default',
                ],
                'data' => [
                    'notification_id' => (string) $notification->id,
                    'category' => (string) $notification->category,
                    'severity' => (string) $notification->severity,
                    'action_url' => (string) ($notification->action_url ?? '/dashboard'),
                ],
            ];

            Http::timeout(4)
                ->withHeaders([
                    'Authorization' => 'key='.$fcmKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://fcm.googleapis.com/fcm/send', $payload);
        } catch (\Throwable $e) {
            Log::warning('SHMS push dispatch skipped: '.$e->getMessage());
        }
    }
}
