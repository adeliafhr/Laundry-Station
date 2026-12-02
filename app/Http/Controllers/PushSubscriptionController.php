<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Menyimpan atau memperbarui langganan push perangkat pengguna login.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:4096'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);

        $endpoint = $validated['endpoint'];
        $endpointHash = hash('sha256', $endpoint);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Perangkat berhasil dihubungkan ke notifikasi Laundry Station.',
        ]);
    }

    /**
     * Menghapus langganan perangkat milik pengguna yang sedang login.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:4096'],
        ]);

        $endpointHash = hash('sha256', $validated['endpoint']);

        $request->user()
            ->pushSubscriptions()
            ->where('endpoint_hash', $endpointHash)
            ->delete();

        return response()->json([
            'message' => 'Langganan notifikasi browser berhasil dihentikan.',
        ]);
    }
}
