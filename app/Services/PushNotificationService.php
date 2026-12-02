<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\PushSubscription;
use App\Models\User;
use Throwable;

class PushNotificationService
{
    /**
     * Mengirim push ke seluruh perangkat milik pengguna.
     *
     * Layanan ini tetap aman dipanggil ketika package Web Push
     * atau VAPID belum dikonfigurasi: notifikasi in-app tetap tersimpan.
     */
    public function sendToUser(User $user, Notification $notification): void
    {
        $publicKey = (string) config('services.webpush.public_key');
        $privateKey = (string) config('services.webpush.private_key');
        $subject = (string) config('services.webpush.subject');

        if (
            $publicKey === '' ||
            $privateKey === '' ||
            $subject === '' ||
            !class_exists(\Minishlink\WebPush\WebPush::class) ||
            !class_exists(\Minishlink\WebPush\Subscription::class)
        ) {
            return;
        }

        $subscriptions = $user->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $webPush = new \Minishlink\WebPush\WebPush([
            'VAPID' => [
                'subject' => $subject,
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $queuedEndpoints = [];

        foreach ($subscriptions as $device) {
            try {
                $subscription = \Minishlink\WebPush\Subscription::create([
                    'endpoint' => $device->endpoint,
                    'publicKey' => $device->public_key,
                    'authToken' => $device->auth_token,
                    'contentEncoding' => $device->content_encoding ?: 'aes128gcm',
                ]);

                $payload = json_encode([
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'body' => $notification->message,
                    'url' => data_get($notification->data, 'url', '/'),
                    'icon' => url('/images/logo.png'),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $webPush->queueNotification($subscription, $payload);
                $queuedEndpoints[] = $device->endpoint;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if (empty($queuedEndpoints)) {
            return;
        }

        foreach ($webPush->flush() as $report) {
            try {
                $endpoint = $report->getEndpoint();

                /** @var PushSubscription|null $device */
                $device = $subscriptions->firstWhere('endpoint', $endpoint);

                if (!$device) {
                    continue;
                }

                if ($report->isSuccess()) {
                    $device->forceFill([
                        'last_used_at' => now(),
                    ])->save();

                    continue;
                }

                if ($report->isSubscriptionExpired()) {
                    $device->delete();
                    continue;
                }

                report(new \RuntimeException(
                    'Web Push gagal dikirim: ' . (string) $report->getReason()
                ));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
