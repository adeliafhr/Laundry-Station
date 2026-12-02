<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class NotificationService
{
    /**
     * Membuat satu notifikasi untuk satu pengguna.
     *
     * Satu event_key hanya boleh menghasilkan satu notifikasi
     * untuk setiap pengguna. Push dikirim hanya untuk notifikasi baru
     * dan setelah transaksi database berhasil commit.
     */
    public function sendOnce(
        User $recipient,
        string $eventKey,
        string $type,
        string $title,
        string $message,
        array $data = []
    ): Notification {
        $eventKey = trim($eventKey);

        if ($eventKey === '') {
            throw new InvalidArgumentException(
                'Event key notifikasi wajib diisi.'
            );
        }

        if (mb_strlen($eventKey) > 191) {
            throw new InvalidArgumentException(
                'Event key maksimal 191 karakter.'
            );
        }

        $notification = $recipient->notifications()->firstOrCreate(
            ['event_key' => $eventKey],
            [
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => empty($data) ? null : $data,
            ]
        );

        if ($notification->wasRecentlyCreated) {
            $sendPush = function () use ($recipient, $notification): void {
                try {
                    app(PushNotificationService::class)
                        ->sendToUser($recipient, $notification);
                } catch (Throwable $exception) {
                    // Push gagal tidak boleh membatalkan notifikasi in-app
                    // atau proses transaksi/antrean yang memicunya.
                    report($exception);
                }
            };

            if (DB::transactionLevel() > 0) {
                DB::afterCommit($sendPush);
            } else {
                $sendPush();
            }
        }

        return $notification;
    }

    /**
     * Versi aman untuk dipanggil dari alur bisnis.
     * Kegagalan notifikasi tidak boleh menggagalkan proses utama.
     */
    public function sendOnceSafely(
        User $recipient,
        string $eventKey,
        string $type,
        string $title,
        string $message,
        array $data = []
    ): ?Notification {
        try {
            return $this->sendOnce(
                $recipient,
                $eventKey,
                $type,
                $title,
                $message,
                $data
            );
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Mengirim notifikasi yang sama kepada seluruh pengguna aktif
     * dengan role tertentu. event_key tetap unik per penerima.
     */
    public function sendToRoleSafely(
        string $role,
        string $eventKey,
        string $type,
        string $title,
        string $message,
        array $data = [],
        ?int $exceptUserId = null
    ): int {
        $recipients = User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->when(
                $exceptUserId,
                fn ($query, $userId) => $query->where('id', '!=', $userId)
            )
            ->get();

        $sentCount = 0;

        foreach ($recipients as $recipient) {
            $notification = $this->sendOnceSafely(
                $recipient,
                $eventKey,
                $type,
                $title,
                $message,
                $data
            );

            if ($notification) {
                $sentCount++;
            }
        }

        return $sentCount;
    }
}
