<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Menentukan halaman notifikasi berdasarkan role.
     */
    private function notificationIndexRouteName(Request $request): string
    {
        return match ($request->user()->role) {
            'owner' => 'owner.notifications.index',
            'cashier' => 'cashier.notifications.index',
            'customer' => 'customer.notifications.index',
            default => 'notifications.index',
        };
    }

    /**
     * Menampilkan seluruh riwayat notifikasi
     * milik pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->paginate(15);

        $unreadCount = $user->notifications()
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', compact(
            'notifications',
            'unreadCount'
        ));
    }

    /**
     * Membaca notifikasi.
     * Jika notifikasi memiliki URL tujuan,
     * pengguna langsung diarahkan ke halaman tersebut.
     */
    public function open(
        Request $request,
        int $notification
    ): RedirectResponse {

        $item = $request->user()
            ->notifications()
            ->findOrFail($notification);

        if (is_null($item->read_at)) {
            $item->update([
                'read_at' => now(),
            ]);
        }

        $targetUrl = data_get($item->data, 'url');

        // Hanya izinkan URL internal berbentuk path.
        if (
            is_string($targetUrl) &&
            str_starts_with($targetUrl, '/') &&
            !str_starts_with($targetUrl, '//')
        ) {
            return redirect()->to($targetUrl);
        }

        return redirect()->route(
            $this->notificationIndexRouteName($request)
        );
    }

    /**
     * Menandai seluruh notifikasi pengguna
     * sebagai sudah dibaca.
     */
    public function markAllRead(
        Request $request
    ): RedirectResponse {

        $request->user()
            ->notifications()
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route($this->notificationIndexRouteName($request))
            ->with(
                'success',
                'Semua notifikasi berhasil ditandai sudah dibaca.'
            );
    }
}
