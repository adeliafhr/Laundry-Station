<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    /**
     * Menampilkan halaman antrean digital pelanggan.
     *
     * Pelanggan hanya dapat melihat antrean
     * dari transaksi miliknya sendiri.
     */
    public function index(Request $request)
    {
        // Validasi filter.
        $validated = $request->validate([
            'date' => [
                'nullable',
                'date',
            ],

            'stage' => [
                'nullable',
                'in:washer,dryer',
            ],

            'status' => [
                'nullable',
                'in:waiting,called,in_progress,completed,skipped',
            ],
        ]);

        $user = $request->user();

        $date = $validated['date'] ?? today()->toDateString();

        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR
        |--------------------------------------------------------------------------
        | Hanya mengambil antrean dari transaksi
        | milik pelanggan yang sedang login.
        */

        $baseQuery = Queue::query()
            ->whereDate('queue_date', $date)
            ->whereHas('transaction', function ($query) use ($user) {

                $query->where('user_id', $user->id);
            });

        /*
        |--------------------------------------------------------------------------
        | STATISTIK ANTREAN
        |--------------------------------------------------------------------------
        | Tidak menggunakan status confirmed.
        */

        $statistics = [

            'total' => (clone $baseQuery)->count(),

            'waiting' => (clone $baseQuery)
                ->where('status', 'waiting')
                ->count(),

            'called' => (clone $baseQuery)
                ->where('status', 'called')
                ->count(),

            'processing' => (clone $baseQuery)
                ->where('status', 'in_progress')
                ->count(),

            'completed' => (clone $baseQuery)
                ->where('status', 'completed')
                ->count(),

            'skipped' => (clone $baseQuery)
                ->where('status', 'skipped')
                ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | ANTREAN AKTIF PELANGGAN
        |--------------------------------------------------------------------------
        | Menampilkan antrean:
        | waiting
        | called
        | in_progress
        |
        | Termasuk Washer dan Dryer.
        */

        $activeQueues = (clone $baseQuery)
            ->whereIn('status', [
                'waiting',
                'called',
                'in_progress',
            ])
            ->with([
                'transaction.service',
                'machine',
                'machineUsage',
            ])
            ->orderByRaw("
                CASE
                    WHEN stage = 'washer' THEN 1
                    WHEN stage = 'dryer' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('queue_number')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | QUERY SELURUH RIWAYAT ANTREAN
        |--------------------------------------------------------------------------
        */

        $query = (clone $baseQuery)->with([
            'transaction.service',
            'machine',
            'machineUsage',
        ]);

        // Filter tahap mesin.
        if (!empty($validated['stage'])) {

            $query->where(
                'stage',
                $validated['stage']
            );
        }

        // Filter status antrean.
        if (!empty($validated['status'])) {

            $query->where(
                'status',
                $validated['status']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PENGURUTAN RIWAYAT ANTREAN
        |--------------------------------------------------------------------------
        | Washer ditampilkan terlebih dahulu,
        | kemudian Dryer.
        */

        $queues = $query
            ->orderByRaw("
                CASE
                    WHEN stage = 'washer' THEN 1
                    WHEN stage = 'dryer' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('queue_number')
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | RETURN VIEW
        |--------------------------------------------------------------------------
        */

        return view('customer.queues.index', compact(
            'queues',
            'activeQueues',
            'statistics',
            'date'
        ));
    }
}
