<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\Machine;
use App\Models\MachineUsage;
use App\Models\SystemSetting;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueController extends Controller
{
    /**
     * Menampilkan halaman monitoring antrean pegawai.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'stage' => ['nullable', 'in:washer,dryer'],
            'status' => [
                'nullable',
                'in:waiting,called,in_progress,completed,skipped',
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        // Tanggal operasional mengikuti WIB.
        $date = $validated['date'] ?? now('Asia/Jakarta')->toDateString();

        // Antrean aktif dari tanggal sebelumnya tetap terlihat sampai
        // selesai/dilewati. Riwayat completed/skipped mengikuti filter tanggal.
        $activeStatuses = ['waiting', 'called', 'in_progress'];

        $applyOperationalQueueScope = function ($query) use (
            $date,
            $activeStatuses
        ) {
            $query->where(function ($visibleQueues) use (
                $date,
                $activeStatuses
            ) {
                $visibleQueues
                    ->whereDate('queue_date', $date)
                    ->orWhere(function ($previousActiveQueues) use (
                        $date,
                        $activeStatuses
                    ) {
                        $previousActiveQueues
                            ->whereDate('queue_date', '<', $date)
                            ->whereIn('status', $activeStatuses);
                    });
            });
        };

        // Statistik menggunakan cakupan antrean operasional yang sama.
        $baseQuery = Queue::query();
        $applyOperationalQueueScope($baseQuery);

        // Daftar antrean.
        $query = Queue::query()->with([
            'transaction.user',
            'transaction.service',
            'transaction.queues',
            'machine',
            'machineUsage',
        ]);
        $applyOperationalQueueScope($query);

        // Filter tahap mesin.
        if (!empty($validated['stage'])) {
            $query->where('stage', $validated['stage']);
        }

        // Filter status.
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Pencarian.
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where(
                    'queue_number',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas('transaction', function ($t) use ($search) {
                        $t->where(
                            'transaction_code',
                            'like',
                            "%{$search}%"
                        )
                            ->orWhereHas('user', function ($u) use ($search) {
                                $u->where('name', 'like', "%{$search}%")
                                    ->orWhere(
                                        'username',
                                        'like',
                                        "%{$search}%"
                                    );
                            });
                    });
            });
        }

        // Pengurutan antrean.
        $queues = $query
            ->orderByRaw("
                CASE
                    WHEN stage = 'washer' THEN 1
                    WHEN stage = 'dryer' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('queue_date')
            ->orderBy('queue_number')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Statistik antrean.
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

        // Monitoring mesin.
        $machines = Machine::query()
            ->with([
                'usages' => function ($q) {
                    $q->where('status', 'in_progress');
                },

                'queues' => function ($q) {
                    $q->with([
                        'transaction.user',
                        'transaction.service',
                    ])
                        ->whereIn('status', [
                            'called',
                            'in_progress',
                        ]);
                },

                'maintenances' => function ($q) {
                    $q->where('status', 'ongoing');
                },
            ])
            ->orderByRaw("
                CASE
                    WHEN type = 'washer' THEN 1
                    WHEN type = 'dryer' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('machine_code')
            ->get();

        return view('pegawai.queues.index', compact(
            'queues',
            'statistics',
            'machines',
            'date'
        ));
    }

    /**
     * Mengonfirmasi antrean dan langsung memulai penggunaan mesin.
     *
     * Tidak menggunakan status confirmed.
     * called langsung berubah menjadi in_progress.
     */
    public function confirm(Queue $queue)
    {
        $duration = SystemSetting::intValue(
            $queue->stage === 'washer' ? 'wash_duration' : 'dry_duration',
            $queue->stage === 'washer' ? 30 : 30
        );

        DB::transaction(function () use ($queue, $duration) {

            // Kunci antrean agar tidak diproses bersamaan.
            $queue = Queue::query()
                ->lockForUpdate()
                ->findOrFail($queue->id);

            // Hanya antrean yang sedang dipanggil
            // yang boleh dikonfirmasi.
            if ($queue->status !== 'called') {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Antrean sudah tidak dalam status dipanggil.',
                ]);
            }

            // Pastikan antrean memiliki reservasi mesin.
            if (!$queue->machine_id) {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Antrean belum mendapatkan reservasi mesin.',
                ]);
            }

            // Kunci mesin yang direservasi.
            $machine = Machine::query()
                ->lockForUpdate()
                ->findOrFail($queue->machine_id);

            // Pastikan jenis mesin sesuai tahap antrean.
            if ($machine->type !== $queue->stage) {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Jenis mesin tidak sesuai dengan tahap antrean.',
                ]);
            }

            // Pastikan mesin masih direservasi.
            if ($machine->status !== 'reserved') {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Reservasi mesin sudah tidak aktif.',
                ]);
            }

            // Pastikan mesin tidak memiliki penggunaan aktif.
            if (
                $machine->usages()
                ->where('status', 'in_progress')
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Mesin sedang digunakan oleh antrean lain.',
                ]);
            }

            // Pastikan mesin tidak sedang maintenance.
            if (
                $machine->maintenances()
                ->where('status', 'ongoing')
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Mesin sedang dalam perbaikan.',
                ]);
            }

            // Pastikan penggunaan untuk antrean ini
            // belum pernah dibuat.
            if (
                MachineUsage::where(
                    'queue_id',
                    $queue->id
                )->exists()
            ) {
                throw ValidationException::withMessages([
                    'queue' =>
                    'Penggunaan mesin untuk antrean ini sudah tercatat.',
                ]);
            }

            // Durasi mengikuti pengaturan standar mesin.
            // Waktu mulai penggunaan mesin.
            $startedAt = now();

            // Buat catatan penggunaan mesin.
            MachineUsage::create([
                'queue_id' => $queue->id,
                'machine_id' => $machine->id,
                'started_at' => $startedAt,
                'duration_minutes' => $duration,
                'estimated_end_at' => $startedAt->copy()
                    ->addMinutes($duration),
                'completed_at' => null,
                'status' => 'in_progress',
            ]);

            // Langsung ubah status antrean.
            // Tidak ada status confirmed.
            $queue->update([
                'status' => 'in_progress',
            ]);

            // Ubah status mesin menjadi sedang digunakan.
            $machine->update([
                'status' => 'in_use',
            ]);
        });

        $queue->refresh()->load('transaction');
        app(ActivityLogService::class)->record(
            'queue.status_changed',
            'Pegawai mengonfirmasi antrean #' . $queue->queue_number . ' untuk transaksi ' . ($queue->transaction?->transaction_code ?? '-') . '.',
            $queue,
            ['status' => 'in_progress', 'stage' => $queue->stage]
        );

        return back()->with(
            'success',
            'Antrean berhasil dikonfirmasi. Proses penggunaan mesin dimulai selama ' . $duration . ' menit.'
        );
    }
}
