<?php

namespace App\Services;

use App\Models\Queue;
use App\Models\Machine;
use App\Models\MachineUsage;
use App\Models\Transaction;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\StampRewardService;

class QueueAutomationService
{
    /**
     * Status antrean yang masih memegang reservasi
     * atau sedang menggunakan mesin.
     */
    private const ACTIVE_QUEUE_STATUSES = [
        'called',
        'in_progress',
    ];

    /**
     * Layanan yang menggunakan Washer.
     */
    private const WASHER_SERVICE_NAMES = [
        'cuci saja',
        'cuci saja (basah)',
        'cuci basah',
    ];

    /**
     * Layanan yang hanya menggunakan Dryer.
     */
    private const DRYER_ONLY_SERVICE_NAMES = [
        'kering saja',
    ];

    /**
     * Layanan yang menggunakan Washer dan Dryer.
     */
    private const WASH_AND_DRY_SERVICE_NAMES = [
        'cuci kering',
        'cuci + kering',
        'cuci dan kering',
    ];

    // ==========================================
    // HELPER IDENTIFIKASI LAYANAN
    // ==========================================

    /**
     * Menyamakan format nama layanan.
     */
    private function normalizeServiceName(?string $name): string
    {
        $name = preg_replace(
            '/\s+/',
            ' ',
            trim((string) $name)
        );

        return mb_strtolower((string) $name);
    }

    /**
     * Memastikan transaksi merupakan layanan Cuci Kering.
     */
    private function isWashAndDry(?Transaction $transaction): bool
    {
        if (!$transaction) {
            return false;
        }

        $serviceName = $this->normalizeServiceName(
            $transaction->service?->name
        );

        return $transaction->service?->type === 'coin'
            && in_array(
                $serviceName,
                self::WASH_AND_DRY_SERVICE_NAMES,
                true
            );
    }

    /**
     * Nama tahap mesin untuk ditampilkan kepada pelanggan.
     */
    private function getStageLabel(string $stage): string
    {
        return $stage === 'washer'
            ? 'mesin cuci'
            : 'mesin pengering';
    }

    /**
     * Mengirim notifikasi kepada pelanggan setelah proses utama
     * berhasil disimpan.
     *
     * Kegagalan notifikasi tidak boleh membatalkan antrean,
     * penggunaan mesin, atau penyelesaian transaksi.
     */
    private function notifyCustomerOnce(
        int $transactionId,
        string $eventKey,
        string $type,
        string $title,
        string $message,
        array $data = []
    ): void {
        try {
            $transaction = Transaction::query()
                ->with('user')
                ->find($transactionId);

            $recipient = $transaction?->user;

            if (!$recipient || $recipient->role !== 'customer') {
                return;
            }

            app(NotificationService::class)->sendOnce(
                $recipient,
                $eventKey,
                $type,
                $title,
                $message,
                $data
            );
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Memberi tahu Owner jika antrean menunggu tetapi seluruh mesin
     * pada tahap tersebut tidak tersedia karena maintenance/rusak.
     * Kondisi mesin yang sama hanya menghasilkan satu notifikasi per Owner.
     */
    private function notifyOwnerIfNoMachineAvailable(string $stage): void
    {
        $waitingQueueExists = Queue::query()
            ->whereDate('queue_date', today())
            ->where('stage', $stage)
            ->where('status', 'waiting')
            ->exists();

        if (!$waitingQueueExists) {
            return;
        }

        $machines = Machine::query()
            ->where('type', $stage)
            ->orderBy('id')
            ->get(['id', 'machine_code', 'status', 'updated_at']);

        $unavailableStatuses = [
            'maintenance',
            'broken',
            'rusak',
            'perawatan',
        ];

        $allMachinesUnavailable = $machines->isEmpty()
            || $machines->every(
                fn (Machine $machine) => in_array(
                    strtolower(trim((string) $machine->status)),
                    $unavailableStatuses,
                    true
                )
            );

        if (!$allMachinesUnavailable) {
            return;
        }

        $machineState = $machines->map(
            fn (Machine $machine) => implode(':', [
                $machine->id,
                strtolower(trim((string) $machine->status)),
                optional($machine->updated_at)->timestamp ?? 0,
            ])
        )->implode('|');

        $stateHash = substr(
            hash('sha256', $machineState !== '' ? $machineState : 'no-machine-registered'),
            0,
            32
        );

        $stageTitle = $stage === 'washer' ? 'Mesin Cuci' : 'Mesin Pengering';

        $message = $machines->isEmpty()
            ? 'Belum ada ' . strtolower($stageTitle) . ' yang terdaftar, sementara terdapat antrean yang menunggu.'
            : 'Terdapat antrean yang menunggu, tetapi seluruh ' . strtolower($stageTitle) . ' sedang maintenance atau rusak. Periksa kondisi mesin agar antrean dapat dilanjutkan.';

        app(NotificationService::class)->sendToRoleSafely(
            'owner',
            'system:no-machine-available:' . $stage . ':' . $stateHash,
            'no_machine_available',
            'Tidak Ada ' . $stageTitle . ' Tersedia',
            $message,
            [
                'url' => route('owner.machines.index', [], false),
                'stage' => $stage,
            ]
        );
    }

    /**
     * Mengambil tanggal antrean.
     */
    private function getQueueDate(Queue $queue): string
    {
        return Carbon::parse($queue->queue_date)
            ->toDateString();
    }

    /**
     * Mengambil nomor antrean paling belakang.
     */
    private function getNextQueueNumber(
        string $queueDate,
        string $stage
    ): int {
        $lastQueueNumber = Queue::query()
            ->whereDate('queue_date', $queueDate)
            ->where('stage', $stage)
            ->orderByDesc('queue_number')
            ->lockForUpdate()
            ->value('queue_number');

        return ((int) $lastQueueNumber) + 1;
    }

    /**
     * Membuat antrean baru jika belum ada antrean aktif
     * untuk transaksi dan tahap mesin yang sama.
     */
    private function createWaitingQueue(
        Transaction $transaction,
        string $stage,
        string $queueDate
    ): bool {

        $hasActiveQueue = $transaction->queues()
            ->where('stage', $stage)
            ->whereIn(
                'status',
                array_merge(
                    ['waiting'],
                    self::ACTIVE_QUEUE_STATUSES
                )
            )
            ->exists();

        if ($hasActiveQueue) {
            return false;
        }

        $nextQueueNumber = $this->getNextQueueNumber(
            $queueDate,
            $stage
        );

        Queue::create([
            'transaction_id' => $transaction->id,

            'machine_id' => null,

            'queue_date' => $queueDate,

            'queue_number' => $nextQueueNumber,

            'stage' => $stage,

            'status' => 'waiting',

            'confirmation_required' => true,

            'duration_minutes' => SystemSetting::intValue($stage === 'washer' ? 'wash_duration' : 'dry_duration', $stage === 'washer' ? 30 : 30),
        ]);

        return true;
    }

    // ==========================================
    // HELPER STATUS MESIN
    // ==========================================

    /**
     * Memperbarui status mesin berdasarkan kondisi
     * penggunaan, reservasi, dan maintenance.
     */
    private function refreshMachineStatus(?int $machineId): void
    {
        if (!$machineId) {
            return;
        }

        $machine = Machine::query()
            ->lockForUpdate()
            ->find($machineId);

        if (!$machine) {
            return;
        }

        $currentStatus = strtolower(
            trim((string) $machine->status)
        );

        // Jangan mengubah mesin yang rusak atau
        // sedang dalam maintenance.
        $blockedStatuses = [
            'maintenance',
            'broken',
            'rusak',
            'perawatan',
        ];

        if (in_array(
            $currentStatus,
            $blockedStatuses,
            true
        )) {
            return;
        }

        $hasMaintenance = $machine->maintenances()
            ->where('status', 'ongoing')
            ->exists();

        if ($hasMaintenance) {
            $machine->update([
                'status' => 'maintenance',
            ]);

            return;
        }

        $hasActiveUsage = $machine->usages()
            ->where('status', 'in_progress')
            ->exists();

        $hasActiveQueue = $machine->queues()
            ->whereIn(
                'status',
                self::ACTIVE_QUEUE_STATUSES
            )
            ->exists();

        if ($hasActiveUsage) {

            $status = 'in_use';
        } elseif ($hasActiveQueue) {

            $status = 'reserved';
        } else {

            $status = 'available';
        }

        $machine->update([
            'status' => $status,
        ]);
    }

    // ==========================================
    // 1. ALOKASI MESIN OTOMATIS
    // ==========================================

    /**
     * Mencari mesin tersedia dan memanggil antrean.
     *
     * Urutan:
     * 1. Washer
     * 2. Dryer
     *
     * Menggunakan FIFO.
     */
    public function dispatchAvailableMachines(
        ?string $stage = null
    ): int {

        if (!SystemSetting::boolValue('auto_machine_allocation', true)) {
            return 0;
        }

        $stages = $stage
            ? [$stage]
            : ['washer', 'dryer'];

        $totalDispatched = 0;

        foreach ($stages as $currentStage) {

            if (!in_array(
                $currentStage,
                ['washer', 'dryer'],
                true
            )) {
                continue;
            }

            while ($this->dispatchOne($currentStage)) {
                $totalDispatched++;
            }

            // Alert hanya untuk Owner ketika antrean tertahan karena
            // seluruh mesin tahap ini tidak terdaftar/maintenance/rusak.
            $this->notifyOwnerIfNoMachineAvailable($currentStage);
        }

        return $totalDispatched;
    }

    /**
     * Mengalokasikan satu mesin kepada antrean tertua.
     *
     * Mesin:
     * available -> reserved
     *
     * Antrean:
     * waiting -> called
     *
     * Batas konfirmasi: 5 menit.
     */
    private function dispatchOne(string $stage): bool
    {
        $dispatchedQueue = DB::transaction(function () use ($stage) {

            // ======================================
            // 1. CARI ANTREAN TERLAMA
            // ======================================

            $queueQuery = Queue::query()
                ->whereDate('queue_date', today())
                ->where('stage', $stage)
                ->where('status', 'waiting')
                ->whereHas('transaction', function ($t) use ($stage) {

                    // ==================================
                    // WASHER
                    // ==================================

                    if ($stage === 'washer') {

                        $t->where('status', 'pending')
                            ->where(function ($payment) {
                                $payment->where('payment_status', 'unpaid')
                                    ->orWhere(function ($reward) {
                                        $reward->where('payment_status', 'paid')
                                            ->whereNotNull('reward_redemption_id');
                                    });
                            })
                            ->whereHas('service', function ($s) {

                                $s->where('type', 'coin')
                                    ->whereIn(
                                        DB::raw(
                                            'LOWER(TRIM(name))'
                                        ),
                                        array_merge(
                                            self::WASHER_SERVICE_NAMES,
                                            self::WASH_AND_DRY_SERVICE_NAMES
                                        )
                                    );
                            });

                        return;
                    }

                    // ==================================
                    // DRYER
                    // ==================================

                    $t->where(function ($state) {

                        // KERING SAJA.
                        $state->where(function ($firstDryer) {

                            $firstDryer
                                ->where('status', 'pending')
                                ->where(function ($payment) {
                                    $payment->where('payment_status', 'unpaid')
                                        ->orWhere(function ($reward) {
                                            $reward->where('payment_status', 'paid')
                                                ->whereNotNull('reward_redemption_id');
                                        });
                                })
                                ->whereHas('service', function ($s) {

                                    $s->where('type', 'coin')
                                        ->whereIn(
                                            DB::raw(
                                                'LOWER(TRIM(name))'
                                            ),
                                            self::DRYER_ONLY_SERVICE_NAMES
                                        );
                                })
                                ->whereDoesntHave(
                                    'queues',
                                    function ($q) {

                                        $q->where(
                                            'stage',
                                            'washer'
                                        );
                                    }
                                );
                        })

                            // CUCI KERING.
                            // Washer harus sudah selesai.
                            ->orWhere(function ($nextDryer) {

                                $nextDryer
                                    ->where('status', 'processing')
                                    ->where('payment_status', 'paid')
                                    ->whereHas('service', function ($s) {

                                        $s->where('type', 'coin')
                                            ->whereIn(
                                                DB::raw(
                                                    'LOWER(TRIM(name))'
                                                ),
                                                self::WASH_AND_DRY_SERVICE_NAMES
                                            );
                                    })
                                    ->whereHas('queues', function ($q) {

                                        $q->where('stage', 'washer')
                                            ->where('status', 'completed');
                                    });
                            });
                    });
                });

            $queue = $queueQuery
                ->orderBy('queue_number')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$queue) {
                return null;
            }

            // ======================================
            // 2. CARI MESIN TERSEDIA
            // ======================================

            $machine = Machine::query()
                ->where('type', $stage)
                ->where('status', 'available')

                ->whereDoesntHave('maintenances', function ($q) {
                    $q->where('status', 'ongoing');
                })

                ->whereDoesntHave('usages', function ($q) {
                    $q->where('status', 'in_progress');
                })

                ->whereDoesntHave('queues', function ($q) {

                    $q->whereIn(
                        'status',
                        self::ACTIVE_QUEUE_STATUSES
                    );
                })

                ->orderBy('machine_code')
                ->lockForUpdate()
                ->first();

            if (!$machine) {
                return null;
            }

            // ======================================
            // 3. PANGGIL ANTREAN
            // ======================================

            $now = now();

            $queue->update([

                'machine_id' => $machine->id,

                'status' => 'called',

                'confirmation_required' => true,

                'called_at' => $now,

                'confirmation_deadline_at' => $now
                    ->copy()
                    ->addMinutes(SystemSetting::intValue('queue_grace_period', 5)),

            ]);

            // ======================================
            // 4. RESERVASI MESIN
            // ======================================

            $machine->update([
                'status' => 'reserved',
            ]);

            // Data dikembalikan agar notifikasi dikirim
            // setelah transaksi database berhasil commit.
            return [
                'queue_id' => (int) $queue->id,
                'queue_number' => (int) $queue->queue_number,
                'transaction_id' => (int) $queue->transaction_id,
            ];
        }, 3);

        if (!$dispatchedQueue) {
            return false;
        }

        $stageLabel = $this->getStageLabel($stage);
        $stageTitle = ucwords($stageLabel);

        // Notifikasi dikirim di luar transaksi utama.
        // Jika notifikasi gagal, antrean tetap berstatus called.
        $this->notifyCustomerOnce(
            $dispatchedQueue['transaction_id'],
            'queue:' . $dispatchedQueue['queue_id'] . ':called',
            'queue_called',
            'Antrean ' . $stageTitle . ' Dipanggil',
            'Antrean ' . $stageLabel . ' kamu sudah dipanggil. Silakan datang dan lakukan konfirmasi dalam waktu 5 menit.',
            [
                'url' => route('customer.queues.index', [], false),
                'queue_id' => $dispatchedQueue['queue_id'],
                'stage' => $stage,
            ]
        );

        // Pegawai perlu mengetahui antrean yang sudah dipanggil dan
        // menunggu konfirmasi pembayaran/penggunaan mesin.
        app(NotificationService::class)->sendToRoleSafely(
            'cashier',
            'queue:' . $dispatchedQueue['queue_id'] . ':awaiting-confirmation',
            'queue_waiting_confirmation',
            'Antrean Menunggu Konfirmasi',
            'Antrean #' . $dispatchedQueue['queue_number'] . ' untuk ' . $stageLabel . ' sudah dipanggil. Verifikasi pembayaran dan mulai penggunaan mesin setelah pelanggan datang.',
            [
                'url' => route('cashier.queues.index', [], false),
                'queue_id' => $dispatchedQueue['queue_id'],
                'queue_number' => $dispatchedQueue['queue_number'],
                'stage' => $stage,
            ]
        );

        return true;
    }

    // ==========================================
    // 2. TIMEOUT ANTREAN 5 MENIT
    // ==========================================

    /**
     * Melewati antrean yang tidak dikonfirmasi
     * selama 5 menit.
     *
     * Semua layanan:
     * called -> skipped
     *
     * Khusus Cuci Kering:
     * skipped -> membuat antrean waiting baru.
     *
     * Layanan lainnya:
     * skipped dan tidak dibuatkan antrean baru.
     */
    public function expireUnconfirmedQueues(): int
    {
        $expiredIds = Queue::query()
            ->where('status', 'called')
            ->whereNotNull('confirmation_deadline_at')
            ->where(
                'confirmation_deadline_at',
                '<=',
                now()
            )
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;

        foreach ($expiredIds as $id) {

            $expiredQueue = DB::transaction(function () use ($id) {

                // ==================================
                // 1. KUNCI ANTREAN
                // ==================================

                $queue = Queue::query()
                    ->lockForUpdate()
                    ->find($id);

                if (
                    !$queue ||
                    $queue->status !== 'called' ||
                    !$queue->confirmation_deadline_at ||
                    $queue->confirmation_deadline_at->isFuture()
                ) {
                    return null;
                }

                // ==================================
                // 2. KUNCI TRANSAKSI
                // ==================================

                $transaction = Transaction::query()
                    ->with('service')
                    ->lockForUpdate()
                    ->find($queue->transaction_id);

                // ==================================
                // 3. IDENTIFIKASI LAYANAN
                // ==================================

                $isWashAndDry = $this->isWashAndDry(
                    $transaction
                );

                $machineId = $queue->machine_id;

                $currentStage = $queue->stage;

                // ==================================
                // 4. LEWATI ANTREAN
                // ==================================

                $queue->update([

                    'status' => 'skipped',

                    'confirmation_required' => false,

                    'skipped_at' => now(),

                    'skip_reason' =>
                    'Pelanggan tidak datang dalam batas waktu 5 menit.',

                ]);

                // ==================================
                // 5. LEPASKAN RESERVASI MESIN
                // ==================================

                $this->refreshMachineStatus($machineId);

                // ==================================
                // 6. ANTREAN ULANG KHUSUS CUCI KERING
                // ==================================

                if (
                    $isWashAndDry &&
                    $transaction->status !== 'completed'
                ) {

                    $queueDate = $this->getQueueDate($queue);

                    // Antrean baru masuk paling belakang.
                    $this->createWaitingQueue(
                        $transaction,
                        $currentStage,
                        $queueDate
                    );
                }

                // Data dikembalikan agar notifikasi dikirim
                // setelah transaksi database berhasil commit.
                return [
                    'stage' => $currentStage,
                    'queue_id' => (int) $queue->id,
                    'transaction_id' => (int) $queue->transaction_id,
                    'is_wash_and_dry' => $isWashAndDry,
                ];
            }, 3);

            // ======================================
            // 7. NOTIFIKASI ANTREAN DILEWATI
            // ======================================

            if ($expiredQueue) {

                $expiredCount++;

                $stage = $expiredQueue['stage'];
                $stageLabel = $this->getStageLabel($stage);
                $stageTitle = ucwords($stageLabel);

                if ($expiredQueue['is_wash_and_dry']) {
                    $message = 'Antrean ' . $stageLabel . ' kamu dilewati karena kamu belum melakukan konfirmasi dalam 5 menit. Sistem sudah menempatkan antrean kamu kembali di urutan paling belakang.';
                } else {
                    $message = 'Antrean ' . $stageLabel . ' kamu dilewati karena kamu belum melakukan konfirmasi dalam 5 menit. Untuk menggunakan mesin, silakan ambil antrean ulang.';
                }

                $this->notifyCustomerOnce(
                    $expiredQueue['transaction_id'],
                    'queue:' . $expiredQueue['queue_id'] . ':skipped',
                    'queue_skipped',
                    'Antrean ' . $stageTitle . ' Dilewati',
                    $message,
                    [
                        'url' => route('customer.queues.index', [], false),
                        'queue_id' => $expiredQueue['queue_id'],
                        'stage' => $stage,
                        'requeued_automatically' => $expiredQueue['is_wash_and_dry'],
                    ]
                );

                // Hanya tahap mesin yang baru dilepaskan.
                // Jika ada antrean berikutnya, langsung panggil.
                $this->dispatchAvailableMachines($stage);
            }
        }

        return $expiredCount;
    }

    // ==========================================
    // 3. MENYELESAIKAN PENGGUNAAN MESIN OTOMATIS
    // ==========================================

    /**
     * Menyelesaikan penggunaan mesin ketika
     * estimasi 30 menit sudah habis.
     *
     * MachineUsage:
     * in_progress -> completed
     *
     * Queue:
     * in_progress -> completed
     *
     * Machine:
     * in_use -> available
     *
     * CUCI KERING:
     * Washer selesai -> membuat antrean Dryer.
     *
     * CUCI SAJA:
     * Washer selesai -> transaksi completed.
     *
     * KERING SAJA:
     * Dryer selesai -> transaksi completed.
     */
    public function completeExpiredUsages(): int
    {
        $expiredIds = MachineUsage::query()
            ->where('status', 'in_progress')
            ->where('estimated_end_at', '<=', now())
            ->orderBy('estimated_end_at')
            ->orderBy('id')
            ->pluck('id');

        $completedCount = 0;

        foreach ($expiredIds as $id) {

            $completedQueue = DB::transaction(function () use ($id) {

                // ==================================
                // 1. KUNCI PENGGUNAAN MESIN
                // ==================================

                $usage = MachineUsage::query()
                    ->lockForUpdate()
                    ->find($id);

                if (
                    !$usage ||
                    $usage->status !== 'in_progress' ||
                    !$usage->estimated_end_at ||
                    $usage->estimated_end_at->isFuture()
                ) {
                    return null;
                }

                // ==================================
                // 2. KUNCI ANTREAN
                // ==================================

                $queue = Queue::query()
                    ->lockForUpdate()
                    ->find($usage->queue_id);

                if (
                    !$queue ||
                    $queue->status !== 'in_progress'
                ) {
                    return null;
                }

                // ==================================
                // 3. KUNCI TRANSAKSI
                // ==================================

                $transaction = Transaction::query()
                    ->with('service')
                    ->lockForUpdate()
                    ->find($queue->transaction_id);

                if (!$transaction) {
                    return null;
                }

                // ==================================
                // 4. KUNCI MESIN
                // ==================================

                $machineId = $usage->machine_id;

                $now = now();

                // ==================================
                // 5. IDENTIFIKASI CUCI KERING
                // ==================================

                $isWashAndDry = $this->isWashAndDry(
                    $transaction
                );

                // ==================================
                // 6. SELESAIKAN PENGGUNAAN MESIN
                // ==================================

                $usage->update([
                    'status' => 'completed',
                    'completed_at' => $now,
                ]);

                // ==================================
                // 7. SELESAIKAN ANTREAN
                // ==================================

                $queue->update([

                    'status' => 'completed',

                    'completed_at' => $now,

                    'confirmation_required' => false,

                ]);

                // ==================================
                // 8. CUCI KERING: WASHER SELESAI
                // ==================================

                if (
                    $queue->stage === 'washer' &&
                    $isWashAndDry
                ) {

                    // Transaksi tetap processing.
                    // Belum selesai karena masih ada Dryer.

                    $transaction->update([
                        'status' => 'processing',
                        'completed_at' => null,
                    ]);

                    // Buat antrean Dryer jika belum ada
                    // antrean Dryer yang masih aktif.

                    $queueDate = $this->getQueueDate($queue);

                    $this->createWaitingQueue(
                        $transaction,
                        'dryer',
                        $queueDate
                    );
                } else {

                    // ==================================
                    // 9. TRANSAKSI SELESAI
                    // ==================================

                    // Berlaku untuk:
                    // - Cuci Saja setelah Washer selesai.
                    // - Kering Saja setelah Dryer selesai.
                    // - Cuci Kering setelah Dryer selesai.

                    $transaction->update([
                        'status' => 'completed',
                        'completed_at' => $now,
                    ]);

                    // Stamp diberikan hanya setelah semua tahap layanan selesai.
                    // Khusus Cuci Kering, pemanggilan ini terjadi setelah tahap Dryer.
                    app(StampRewardService::class)
                        ->awardForCompletedTransaction($transaction);
                }

                // ==================================
                // 10. BEBASKAN MESIN
                // ==================================

                $this->refreshMachineStatus($machineId);

                // Data dikembalikan agar notifikasi dikirim
                // setelah transaksi database berhasil commit.
                return [
                    'stage' => $queue->stage,
                    'queue_id' => (int) $queue->id,
                    'transaction_id' => (int) $transaction->id,
                    'is_wash_and_dry' => $isWashAndDry,
                    'transaction_completed' => !(
                        $queue->stage === 'washer' && $isWashAndDry
                    ),
                ];
            }, 3);

            // ======================================
            // 11. NOTIFIKASI PENYELESAIAN
            // ======================================

            if ($completedQueue) {

                $completedCount++;

                // Washer pada layanan Cuci Kering selesai,
                // tetapi pelanggan masih menunggu tahap Dryer.
                if (
                    $completedQueue['stage'] === 'washer' &&
                    $completedQueue['is_wash_and_dry']
                ) {
                    $this->notifyCustomerOnce(
                        $completedQueue['transaction_id'],
                        'queue:' . $completedQueue['queue_id'] . ':washer_completed',
                        'washer_completed',
                        'Pencucian Selesai',
                        'Tahap pencucian selesai. Cucian kamu sekarang menunggu giliran mesin pengering. Kami akan memberi tahu saat antrean mesin pengering dipanggil.',
                        [
                            'url' => route('customer.queues.index', [], false),
                            'queue_id' => $completedQueue['queue_id'],
                            'stage' => 'washer',
                        ]
                    );
                } elseif ($completedQueue['transaction_completed']) {
                    // Berlaku ketika seluruh tahapan layanan selesai,
                    // termasuk Cuci Saja dan Kering Saja.
                    $this->notifyCustomerOnce(
                        $completedQueue['transaction_id'],
                        'transaction:' . $completedQueue['transaction_id'] . ':completed',
                        'transaction_completed',
                        'Seluruh Proses Laundry Selesai',
                        'Seluruh proses laundry selesai. Silakan ambil cucian kamu.',
                        [
                            'url' => route('customer.history.index', [], false),
                            'transaction_id' => $completedQueue['transaction_id'],
                        ]
                    );
                }

                // Washer selesai:
                // sistem dapat langsung memanggil antrean
                // Dryer jika mesin pengering tersedia.

                // Dryer selesai:
                // sistem dapat memanggil pelanggan berikutnya.
                $this->dispatchAvailableMachines();
            }
        }

        return $completedCount;
    }
}
