<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        // ==========================================
        // VALIDASI FILTER
        // ==========================================

        $validated = $request->validate([
            'date' => ['nullable', 'date'],

            'stage' => ['nullable', 'in:washer,dryer'],

            'status' => [
                'nullable',
                'in:waiting,called,in_progress,completed,skipped'
            ],

            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        // ==========================================
        // QUERY ANTREAN
        // ==========================================

        $query = Queue::with([
            'transaction.user',
            'transaction.service',
            'machine',
            'machineUsage',
        ])->whereDate('queue_date', $date);

        // PENCARIAN ANTREAN
        if (!empty($validated['search'])) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('queue_number', 'like', "%{$search}%")

                    ->orWhereHas('transaction', function ($t) use ($search) {

                        $t->where('transaction_code', 'like', "%{$search}%")

                            ->orWhereHas('user', function ($u) use ($search) {

                                $u->where('name', 'like', "%{$search}%")
                                    ->orWhere('username', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // FILTER TAHAP MESIN
        if (!empty($validated['stage'])) {
            $query->where('stage', $validated['stage']);
        }

        // FILTER STATUS
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // ==========================================
        // DAFTAR ANTREAN
        // ==========================================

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

        // ==========================================
        // STATISTIK ANTREAN
        // ==========================================

        $today = Queue::whereDate('queue_date', $date);

        $statistics = [

            'total' => (clone $today)->count(),

            'waiting' => (clone $today)
                ->where('status', 'waiting')
                ->count(),

            'called' => (clone $today)
                ->where('status', 'called')
                ->count(),

            'processing' => (clone $today)
                ->where('status', 'in_progress')
                ->count(),

            'completed' => (clone $today)
                ->where('status', 'completed')
                ->count(),

            'skipped' => (clone $today)
                ->where('status', 'skipped')
                ->count(),

        ];

        // ==========================================
        // KIRIM DATA KE VIEW
        // ==========================================

        return view('owner.queues.index', compact(
            'queues',
            'statistics',
            'date'
        ));
    }
}
