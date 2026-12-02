<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard operasional pegawai.
     */
    public function index()
    {
        $today = today()->toDateString();

        $cancelledStatuses = [
            'cancelled',
            'canceled',
            'dibatalkan',
        ];

        // ==========================================
        // 1. STATISTIK TRANSAKSI
        // ==========================================

        $todayTransactions = Transaction::query()
            ->whereDate('created_at', $today)
            ->count();

        $pendingPayments = Transaction::query()
            ->where('payment_method', 'cash')
            ->where('payment_status', 'unpaid')
            ->whereNotIn('status', $cancelledStatuses)
            ->count();

        // ==========================================
        // 2. TRANSAKSI YANG MEMBUTUHKAN VERIFIKASI
        // ==========================================

        $verificationQuery = Transaction::query()
            ->where(function (Builder $payment) {
                $payment->where('payment_status', 'unpaid')
                    ->orWhere(function (Builder $reward) {
                        $reward->where('payment_status', 'paid')
                            ->whereNotNull('reward_redemption_id');
                    });
            })
            ->whereNotIn('status', $cancelledStatuses)
            ->where(function (Builder $query) {
                // REGULER: menunggu pemeriksaan berat aktual.
                $query->where(function (Builder $regular) {
                    $regular
                        ->where('status', 'pending')
                        ->whereNull('actual_weight')
                        ->whereHas('service', function ($service) {
                            $service->where('type', 'regular');
                        });
                })

                    // COIN: antrean sudah dipanggil dan siap dikonfirmasi.
                    ->orWhere(function (Builder $coin) {
                        $coin
                            ->where('status', 'pending')
                            ->whereHas('service', function ($service) {
                                $service->where('type', 'coin');
                            })
                            ->whereHas('queues', function ($queue) {
                                $queue
                                    ->where('status', 'called')
                                    ->where('confirmation_required', true);
                            });
                    });
            });

        $pendingVerification = (clone $verificationQuery)->count();

        // Ambil seluruh data agar tombol "Lihat Selengkapnya"
        // dapat menampilkan semua transaksi yang menunggu verifikasi.
        $verificationTransactions = (clone $verificationQuery)
            ->with([
                'user:id,name,username,phone',
                'service:id,name,type,price',
                'queues' => function ($queue) {
                    $queue
                        ->where('status', 'called')
                        ->where('confirmation_required', true)
                        ->with('machine:id,machine_code,type');
                },
            ])
            ->latest()
            ->get();

        // ==========================================
        // 3. DATA FORM BUAT TRANSAKSI BARU
        // ==========================================

        $customers = User::query()
            ->where('role', 'customer')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        $regularServices = Service::query()
            ->where('type', 'regular')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'type',
                'price',
            ]);

        $selfServices = Service::query()
            ->where('type', 'coin')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'type',
                'price',
            ]);

        // ==========================================
        // 4. RIWAYAT TRANSAKSI HARI INI
        // ==========================================

        $recentTransactions = Transaction::query()
            ->whereDate('created_at', $today)
            ->with([
                'user:id,name,username,phone',
                'service:id,name,type,price',
            ])
            ->latest()
            ->take(5)
            ->get();

        // ==========================================
        // 5. STATISTIK DAN PREVIEW ANTREAN
        // ==========================================

        // Tidak dibatasi tanggal karena antrean aktif
        // dapat berlanjut melewati pergantian hari.
        $activeQueueQuery = Queue::query()
            ->whereIn('status', [
                'waiting',
                'called',
                'in_progress',
            ]);

        $activeQueues = (clone $activeQueueQuery)->count();

        $waitingQueues = (clone $activeQueueQuery)
            ->where('status', 'waiting')
            ->count();

        $calledQueues = (clone $activeQueueQuery)
            ->where('status', 'called')
            ->count();

        $processingQueues = (clone $activeQueueQuery)
            ->where('status', 'in_progress')
            ->count();

        // Maksimal empat antrean sebagai preview dashboard.
        $queuePreview = (clone $activeQueueQuery)
            ->with([
                'transaction.user:id,name,username',
                'transaction.service:id,name,type',
                'machine:id,machine_code,type,status',
            ])
            ->orderByRaw("
                CASE
                    WHEN status = 'called' THEN 1
                    WHEN status = 'waiting' THEN 2
                    WHEN status = 'in_progress' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('queue_date')
            ->orderBy('queue_number')
            ->take(4)
            ->get();

        // ==========================================
        // 6. MONITORING MESIN
        // ==========================================

        $machines = Machine::query()
            ->with([
                'usages' => function ($usage) {
                    $usage
                        ->where('status', 'in_progress')
                        ->with('queue.transaction.user');
                },

                'queues' => function ($queue) {
                    $queue
                        ->whereIn('status', [
                            'called',
                            'in_progress',
                        ])
                        ->with([
                            'transaction.user',
                            'transaction.service',
                        ]);
                },

                'maintenances' => function ($maintenance) {
                    $maintenance->where('status', 'ongoing');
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

        $washerMachines = $machines->where('type', 'washer');
        $dryerMachines = $machines->where('type', 'dryer');

        $washerTotal = $washerMachines->count();
        $dryerTotal = $dryerMachines->count();

        $availableWashers = $washerMachines
            ->where('status', 'available')
            ->count();

        $availableDryers = $dryerMachines
            ->where('status', 'available')
            ->count();

        $runningMachines = $machines
            ->where('status', 'in_use')
            ->count();

        $reservedMachines = $machines
            ->where('status', 'reserved')
            ->count();

        $maintenanceMachines = $machines
            ->whereIn('status', [
                'maintenance',
                'broken',
            ])
            ->count();

        $availableMachines = $machines
            ->where('status', 'available')
            ->count();

        $totalMachines = $machines->count();

        // Preview hanya empat mesin: dua washer dan dua dryer.
        // Dengan grid dua kolom, tampil tepat dua baris.
        $machinePreview = $washerMachines
            ->take(2)
            ->concat($dryerMachines->take(2))
            ->values();

        // ==========================================
        // 7. TAMPILKAN DASHBOARD
        // ==========================================

        return view('pegawai.dashboard', compact(
            'todayTransactions',
            'pendingPayments',
            'pendingVerification',
            'verificationTransactions',
            'customers',
            'regularServices',
            'selfServices',
            'recentTransactions',
            'activeQueues',
            'waitingQueues',
            'calledQueues',
            'processingQueues',
            'queuePreview',
            'machines',
            'machinePreview',
            'washerTotal',
            'dryerTotal',
            'availableWashers',
            'availableDryers',
            'runningMachines',
            'reservedMachines',
            'maintenanceMachines',
            'availableMachines',
            'totalMachines'
        ));
    }
}
