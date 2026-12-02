<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Queue;
use App\Models\Service;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\StampHistory;
use App\Models\RewardRedemption;
use App\Services\CustomerTransactionStatusService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard pelanggan.
     *
     * Seluruh data dashboard diambil dari tabel yang menjadi sumber data
     * aplikasi: users, transactions, queues, machines, services,
     * dan system_settings.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $user->refresh();

        // =====================================================
        // 1. STAMP REWARD DAN STATUS PROFIL
        // =====================================================

        // users.stamps merupakan saldo stamp yang juga dipakai
        // pada halaman pembuatan transaksi.
        $stampTarget = max(
            (int) (
                SystemSetting::query()
                    ->where('key', 'stamp_reward_threshold')
                    ->value('value') ?? 10
            ),
            1
        );

        $currentStamps = max(0, (int) ($user->stamps ?? 0));

        $stampProgress = min(
            100,
            (int) round(($currentStamps / $stampTarget) * 100)
        );

        $remainingStamps = max(0, $stampTarget - $currentStamps);

        $freeWashBalance = max(
            0,
            (int) ($user->free_wash_balance ?? 0)
        );

        // =====================================================
        // 2. PESANAN AKTIF MILIK PELANGGAN
        // =====================================================

        // Status transaksi yang sudah tidak aktif.
        $terminalStatuses = [
            'completed',
            'complete',
            'selesai',
            'cancelled',
            'canceled',
            'dibatalkan',
        ];

        $activeTransactionQuery = $user->transactions()
            ->whereNull('completed_at')
            ->whereNotIn('status', $terminalStatuses)
            // Pesanan yang antrean TERBARUNYA dilewati tidak lagi
            // ditampilkan sebagai pesanan aktif, kecuali sistem sudah
            // membuat antrean aktif baru (misalnya antre ulang Cuci Kering).
            ->whereNotIn('id', function ($query) {
                $query->select('latest_skipped.transaction_id')
                    ->from('queues as latest_skipped')
                    ->where('latest_skipped.status', 'skipped')
                    ->whereIn('latest_skipped.id', function ($latestIds) {
                        $latestIds->selectRaw('MAX(id)')
                            ->from('queues')
                            ->groupBy('transaction_id');
                    })
                    ->whereNotExists(function ($activeQueue) {
                        $activeQueue->selectRaw('1')
                            ->from('queues as active_queue')
                            ->whereColumn(
                                'active_queue.transaction_id',
                                'latest_skipped.transaction_id'
                            )
                            ->whereIn('active_queue.status', [
                                'waiting',
                                'called',
                                'in_progress',
                            ]);
                    });
            });

        // Hitung seluruh pesanan aktif, bukan hanya dua data preview.
        $activeCount = (clone $activeTransactionQuery)->count();

        // Dashboard hanya menampilkan dua pesanan aktif terbaru.
        $activeTransactions = (clone $activeTransactionQuery)
            ->with([
                'service:id,name,type,price',
                'queues' => function ($query) {
                    $query
                        ->select([
                            'id',
                            'transaction_id',
                            'machine_id',
                            'queue_number',
                            'stage',
                            'status',
                            'queue_date',
                            'started_at',
                            'completed_at',
                            'skipped_at',
                            'duration_minutes',
                        ])
                        ->with('machine:id,machine_code,type,status')
                        ->orderBy('id');
                },
            ])
            ->latest()
            ->take(2)
            ->get()
            ->map(fn (Transaction $transaction) => $this->decorateTransaction($transaction));

        // =====================================================
        // 3. RIWAYAT TRANSAKSI TERBARU
        // =====================================================

        $totalTransactions = $user->transactions()->count();

        $transactions = $user->transactions()
            ->with([
                'service:id,name,type,price',
                'queues' => function ($query) {
                    $query
                        ->select([
                            'id',
                            'transaction_id',
                            'machine_id',
                            'queue_number',
                            'stage',
                            'status',
                            'queue_date',
                            'started_at',
                            'completed_at',
                            'skipped_at',
                            'duration_minutes',
                        ])
                        ->with('machine:id,machine_code,type,status')
                        ->orderBy('id');
                },
            ])
            ->latest()
            ->take(2)
            ->get()
            ->map(fn (Transaction $transaction) => $this->decorateTransaction($transaction));

        // =====================================================
        // 4. ANTREAN YANG SEDANG DILAYANI SECARA GLOBAL
        // =====================================================

        // Bagian ini merupakan monitor antrean outlet, sehingga tidak
        // dibatasi hanya pada transaksi milik pelanggan yang login.
        // Data yang ditampilkan hanya nomor antrean dan mesin, tanpa
        // membocorkan nama atau informasi pribadi pelanggan lain.
        $activeQueueQuery = Queue::query()
            ->whereDate('queue_date', today())
            ->whereIn('status', [
                'waiting',
                'called',
                'in_progress',
            ])
            ->whereNull('completed_at')
            ->whereNull('skipped_at')
            ->with('machine:id,machine_code,type,status');

        $runningQueues = (clone $activeQueueQuery)
            ->where('status', 'in_progress')
            ->orderBy('started_at')
            ->orderBy('queue_number')
            ->get();

        // Antrean berstatus called lebih dahulu karena sudah dipanggil
        // dan mendapat reservasi mesin. Setelah itu baru antrean waiting.
        $nextQueues = (clone $activeQueueQuery)
            ->whereIn('status', [
                'called',
                'waiting',
            ])
            ->orderByRaw("
                CASE
                    WHEN status = 'called' THEN 1
                    WHEN status = 'waiting' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();

        $queueOverview = collect([
            [
                'stage' => 'washer',
                'title' => 'Antrean Mesin Cuci',
                'verb' => 'Sedang mencuci',
            ],
            [
                'stage' => 'dryer',
                'title' => 'Antrean Mesin Pengering',
                'verb' => 'Sedang mengeringkan',
            ],
        ])->map(function (array $item) use ($runningQueues, $nextQueues) {
            // Satu tahap dapat berjalan di beberapa mesin sekaligus.
            // Tampilkan semua antrean in_progress untuk tahap tersebut.
            $item['running'] = $runningQueues
                ->where('stage', $item['stage'])
                ->values();

            $item['next'] = $nextQueues->firstWhere(
                'stage',
                $item['stage']
            );

            if ($item['running']->isNotEmpty()) {
                $item['state_label'] = $item['running']->count() . ' Sedang Dilayani';
            } elseif ($item['next']?->status === 'called') {
                $item['state_label'] = 'Sedang Dipanggil';
            } elseif ($item['next']) {
                $item['state_label'] = 'Menunggu';
            } else {
                $item['state_label'] = 'Tidak Aktif';
            }

            return $item;
        });

        // =====================================================
        // 5. MONITORING KETERSEDIAAN MESIN
        // =====================================================

        // Nilai type dan status mengikuti nilai yang benar-benar
        // digunakan oleh MachineSeeder dan QueueAutomationService:
        // type: washer / dryer
        // status: available / reserved / in_use / maintenance / broken
        $machines = Machine::query()
            ->orderBy('machine_code')
            ->get([
                'id',
                'machine_code',
                'type',
                'status',
            ]);

        $washerMachines = $machines
            ->where('type', 'washer')
            ->values();

        $dryerMachines = $machines
            ->where('type', 'dryer')
            ->values();

        $availableWashers = $washerMachines
            ->where('status', 'available')
            ->count();

        $availableDryers = $dryerMachines
            ->where('status', 'available')
            ->count();

        $usedWashers = $washerMachines
            ->where('status', 'in_use')
            ->count();

        $usedDryers = $dryerMachines
            ->where('status', 'in_use')
            ->count();

        // =====================================================
        // 6. DAFTAR HARGA DARI LAYANAN AKTIF
        // =====================================================

        // Harga tidak ditulis manual di Blade. Semua harga diambil
        // langsung dari tabel services agar mengikuti perubahan Owner.
        $priceServices = Service::query()
            ->where('is_active', true)
            ->orderByRaw("
                CASE
                    WHEN type = 'regular' THEN 1
                    WHEN type = 'coin' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'type',
                'price',
            ]);

        $regularPriceServices = $priceServices
            ->where('type', 'regular')
            ->values();

        $coinPriceServices = $priceServices
            ->where('type', 'coin')
            ->values();

        // Preview dashboard: prioritaskan satu layanan Reguler dan satu Self Service.
        $pricePreview = collect([
            $regularPriceServices->first(),
            $coinPriceServices->first(),
        ])->filter()->values();

        // Jika salah satu kategori belum tersedia, isi slot preview
        // dengan layanan aktif lain agar tetap menampilkan maksimal dua layanan.
        if ($pricePreview->count() < 2) {
            $additionalPricePreview = $priceServices
                ->reject(fn (Service $service) => $pricePreview->contains('id', $service->id))
                ->take(2 - $pricePreview->count());

            $pricePreview = $pricePreview
                ->concat($additionalPricePreview)
                ->values();
        }

        return view('customer.dashboard', compact(
                'user',

                // Stamp reward
                'stampTarget',
                'currentStamps',
                'stampProgress',
                'remainingStamps',
                'freeWashBalance',

                // Pesanan customer
                'activeCount',
                'activeTransactions',
                'totalTransactions',
                'transactions',

                // Antrean mesin
                'runningQueues',
                'nextQueues',
                'queueOverview',

                // Monitoring mesin
                'washerMachines',
                'dryerMachines',
                'availableWashers',
                'availableDryers',
                'usedWashers',
                'usedDryers',

                // Daftar harga
                'priceServices',
                'regularPriceServices',
                'coinPriceServices',
                'pricePreview'
        ));
    }

    /**
     * Menyiapkan status dan timeline transaksi untuk tampilan pelanggan.
     *
     * Pemetaan status dipusatkan di CustomerTransactionStatusService agar
     * Pesanan Aktif dan Riwayat Transaksi menggunakan aturan yang sama.
     */
    private function decorateTransaction(Transaction $transaction): Transaction
    {
        return app(CustomerTransactionStatusService::class)
            ->decorate($transaction);
    }

}
