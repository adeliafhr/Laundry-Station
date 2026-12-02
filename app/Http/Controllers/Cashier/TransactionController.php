<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Machine;
use App\Models\MachineUsage;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\StampRewardService;
use App\Services\ActivityLogService;
use App\Services\NotificationService;

class TransactionController extends Controller
{
    /**
     * Halaman transaksi Reguler / Drop Off.
     */
    public function regular(Request $request)
    {
        return $this->transactionPage(
            $request,
            'regular',
            'pegawai.transactions.regular',
            'Transaksi Reguler / Drop Off',
            'Kelola pesanan reguler dan pantau konfirmasi berat cucian pelanggan.'
        );
    }

    /**
     * Halaman transaksi Self Service / Coin.
     */
    public function coin(Request $request)
    {
        return $this->transactionPage(
            $request,
            'coin',
            'pegawai.transactions.coin',
            'Transaksi Self Service / Coin',
            'Kelola pesanan self service dan pantau status pembayaran serta antrean mesin.'
        );
    }

    /**
     * Mengambil data transaksi berdasarkan jenis layanan.
     */
    private function transactionPage(
        Request $request,
        string $type,
        string $view,
        string $pageTitle,
        string $pageDescription
    ) {
        // Validasi filter
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'payment_status' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date'],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from'
            ],
        ]);

        // Query dasar berdasarkan jenis layanan
        $baseQuery = Transaction::whereHas(
            'service',
            function ($service) use ($type) {
                $service->where('type', $type);
            }
        );

        // Relasi transaksi
        $query = (clone $baseQuery)->with([
            'user:id,name,username,phone',
            'service:id,name,type,price',
            'queues.machine:id,machine_code,type',
            'queues.machineUsage',
        ]);

        // Pencarian
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where(
                    'transaction_code',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas('user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('service', function ($service) use ($search) {
                        $service->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter status transaksi
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Filter pembayaran
        if (!empty($validated['payment_status'])) {
            $query->where(
                'payment_status',
                $validated['payment_status']
            );
        }

        // Filter tanggal awal
        if (!empty($validated['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated['date_from']
            );
        }

        // Filter tanggal akhir
        if (!empty($validated['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated['date_to']
            );
        }

        // Daftar transaksi
        $transactions = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Statistik
        $totalTransactions = (clone $baseQuery)->count();

        $todayTransactions = (clone $baseQuery)
            ->whereDate('created_at', today())
            ->count();

        $unpaidTransactions = (clone $baseQuery)
            ->where('payment_status', 'unpaid')
            ->count();

        // Pilihan filter
        $statusOptions = (clone $baseQuery)
            ->whereNotNull('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        $paymentOptions = (clone $baseQuery)
            ->whereNotNull('payment_status')
            ->distinct()
            ->orderBy('payment_status')
            ->pluck('payment_status');

        return view($view, compact(
            'transactions',
            'totalTransactions',
            'todayTransactions',
            'unpaidTransactions',
            'statusOptions',
            'paymentOptions',
            'type',
            'pageTitle',
            'pageDescription'
        ));
    }

    /**
     * Konfirmasi berat aktual dan pembayaran transaksi Reguler.
     *
     * Status:
     * pending -> received
     */
    public function confirmRegular(
        Request $request,
        Transaction $transaction
    ) {
        $validated = $request->validate([
            'actual_weight' => [
                'required',
                'numeric',
                'min:0.1',
                'max:100'
            ],
        ]);

        $updatedTransaction = DB::transaction(function () use (
            $request,
            $transaction,
            $validated
        ) {
            $transaction = Transaction::with('service')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            // Pastikan transaksi benar-benar Reguler
            if (
                !$transaction->service ||
                $transaction->service->type !== 'regular' ||
                $transaction->status !== 'pending' ||
                $transaction->actual_weight !== null ||
                $transaction->payment_status !== 'unpaid'
            ) {
                throw ValidationException::withMessages([
                    'actual_weight' =>
                    'Transaksi tidak dapat dikonfirmasi atau sudah diproses.'
                ]);
            }

            $weight = (float) $validated['actual_weight'];
            $price = (float) $transaction->service->price;

            $serviceName = mb_strtolower(
                trim($transaction->service->name)
            );

            // Hitung ulang harga berdasarkan berat aktual
            if ($serviceName === 'setrika per kg') {
                $subtotal = $price * $weight;
            } else {
                // Setiap maksimal 8 kg dihitung 1 paket
                $packageCount = (int) ceil($weight / 8);
                $subtotal = $price * $packageCount;
            }

            $subtotal = round($subtotal, 2);

            $discount = (float) $transaction->discount_amount;

            $now = now();
            $cashierId = $request->user()->id;

            // Konfirmasi berat dan pembayaran
            // Status berubah menjadi received,
            // bukan langsung processing.
            $transaction->update([
                'actual_weight' => $weight,

                'subtotal' => $subtotal,
                'total_amount' => max(0, $subtotal - $discount),

                'payment_status' => 'paid',
                'paid_at' => $now,
                'received_by' => $cashierId,

                'verified_by' => $cashierId,
                'verified_at' => $now,

                'status' => 'received',
            ]);

            return $transaction;
        });

        app(ActivityLogService::class)->record(
            'payment.verified',
            'Pegawai memverifikasi pembayaran transaksi ' . $updatedTransaction->transaction_code . '.',
            $updatedTransaction,
            ['payment_method' => $updatedTransaction->payment_method, 'total_amount' => (float) $updatedTransaction->total_amount]
        );

        return redirect()
            ->route('cashier.transactions.show', $updatedTransaction->id)
            ->with(
                'success',
                'Berat cucian berhasil dikonfirmasi dan pembayaran berhasil dicatat. Pesanan telah diterima.'
            );
    }

    /**
     * Memulai proses laundry Reguler.
     *
     * Status:
     * received -> processing
     */
    public function startRegularProcessing(
        Request $request,
        Transaction $transaction
    ) {
        DB::transaction(function () use ($transaction) {

            $transaction = Transaction::with('service')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if (
                !$transaction->service ||
                $transaction->service->type !== 'regular' ||
                $transaction->status !== 'received' ||
                $transaction->payment_status !== 'paid' ||
                $transaction->actual_weight === null
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                    'Transaksi belum memenuhi syarat untuk mulai diproses.'
                ]);
            }

            $transaction->update([
                'status' => 'processing',
            ]);
        });

        // Notifikasi pelanggan hanya dikirim ketika pegawai benar-benar
        // memulai pengerjaan transaksi Reguler.
        $updatedTransaction = Transaction::query()
            ->with('user')
            ->find($transaction->id);

        if ($updatedTransaction?->user) {
            app(NotificationService::class)->sendOnceSafely(
                $updatedTransaction->user,
                'transaction:' . $updatedTransaction->id . ':regular:processing',
                'regular_processing',
                'Pesanan Mulai Diproses',
                'Pesanan Reguler kamu sudah mulai dikerjakan oleh pegawai.',
                [
                    'url' => route('customer.history.index', [], false),
                    'transaction_id' => $updatedTransaction->id,
                ]
            );
        }

        return redirect()
            ->route('cashier.transactions.show', $transaction->id)
            ->with(
                'success',
                'Pesanan reguler berhasil diperbarui menjadi sedang diproses.'
            );
    }

    /**
     * Menyelesaikan transaksi Reguler.
     *
     * Status:
     * processing -> completed
     */
    public function completeRegular(
        Request $request,
        Transaction $transaction
    ) {
        DB::transaction(function () use ($transaction) {

            $transaction = Transaction::with('service')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if (
                !$transaction->service ||
                $transaction->service->type !== 'regular' ||
                $transaction->status !== 'processing'
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                    'Hanya transaksi reguler yang sedang diproses yang dapat diselesaikan.'
                ]);
            }

            $transaction->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            // Berikan stamp setelah transaksi Reguler selesai.
            app(StampRewardService::class)
                ->awardForCompletedTransaction($transaction);
        });

        // Beri tahu pelanggan bahwa pesanan Reguler sudah selesai.
        $completedTransaction = Transaction::query()
            ->with('user')
            ->find($transaction->id);

        if ($completedTransaction?->user) {
            app(NotificationService::class)->sendOnceSafely(
                $completedTransaction->user,
                'transaction:' . $completedTransaction->id . ':regular:completed',
                'regular_completed',
                'Pesanan Selesai',
                'Pesanan Reguler kamu sudah selesai dan siap diambil.',
                [
                    'url' => route('customer.history.index', [], false),
                    'transaction_id' => $completedTransaction->id,
                ]
            );
        }

        return redirect()
            ->route('cashier.transactions.show', $transaction->id)
            ->with(
                'success',
                'Pesanan reguler berhasil diselesaikan dan siap diambil pelanggan.'
            );
    }


    /**
     * Konfirmasi pembayaran dan penggunaan mesin Self Service / Coin.
     *
     * Tahap pertama:
     * - Memvalidasi berat aktual maksimal 8 kg.
     * - Menyimpan berat aktual.
     * - Mencatat pembayaran.
     * - Mengubah transaksi menjadi processing.
     *
     * Tahap berikutnya (dryer):
     * - Tidak meminta pembayaran ulang.
     * - Tidak meminta input berat ulang.
     * - Kasir mengonfirmasi penggunaan mesin dryer.
     *
     * Setelah dikonfirmasi:
     * - Antrean menjadi in_progress.
     * - Mesin menjadi in_use.
     * - Timer 30 menit dimulai.
     * - MachineUsage dicatat.
     */
    public function confirmCoin(
        Request $request,
        Transaction $transaction
    ) {
        // Berat aktual hanya diisi pada konfirmasi pertama.
        $validated = $request->validate([
            'actual_weight' => [
                'nullable',
                'numeric',
                'min:0.1',
                'max:8',
            ],
        ], [
            'actual_weight.max' =>
            'Self Service maksimal 8 kg untuk satu kali penggunaan.',
        ]);

        $confirmationResult = DB::transaction(function () use (
            $request,
            $transaction,
            $validated
        ) {

            $transaction = Transaction::with('service')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            // Pastikan transaksi merupakan Self Service / Coin.
            if (
                !$transaction->service ||
                $transaction->service->type !== 'coin'
            ) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Transaksi bukan Self Service / Coin.'
                ]);
            }

            // Cari antrean yang sedang dipanggil.
            $queue = $transaction->queues()
                ->where('status', 'called')
                ->where('confirmation_required', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$queue) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Tidak ada antrean yang menunggu konfirmasi.'
                ]);
            }

            $now = now();

            // Pastikan batas waktu konfirmasi belum habis.
            if (
                !$queue->confirmation_deadline_at ||
                $queue->confirmation_deadline_at->lte($now)
            ) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Waktu konfirmasi sudah habis. Antrean akan dilewati.'
                ]);
            }

            // Pastikan mesin sudah dialokasikan.
            if (!$queue->machine_id) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Mesin belum dialokasikan.'
                ]);
            }

            // Kunci mesin.
            $machine = Machine::query()
                ->lockForUpdate()
                ->find($queue->machine_id);

            if (
                !$machine ||
                $machine->status !== 'reserved' ||
                $machine->type !== $queue->stage
            ) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Mesin tidak dalam status reservasi atau tidak sesuai tahap antrean.'
                ]);
            }

            // Periksa apakah transaksi memiliki antrean Washer.
            $hasWasherQueue = $transaction->queues()
                ->where('stage', 'washer')
                ->exists();

            // ==========================================
            // KONDISI 1: PEMBAYARAN PERTAMA
            // ==========================================

            $isRewardTransaction = !is_null($transaction->reward_redemption_id);

            $initialPayment =
                $transaction->status === 'pending' &&
                (
                    $transaction->payment_status === 'unpaid' ||
                    (
                        $transaction->payment_status === 'paid' &&
                        $isRewardTransaction
                    )
                ) &&
                (
                    $queue->stage === 'washer' ||
                    (
                        $queue->stage === 'dryer' &&
                        !$hasWasherQueue
                    )
                );

            // ==========================================
            // KONDISI 2: LANJUTAN WASHER KE DRYER
            // ==========================================

            $nextDryer =
                $queue->stage === 'dryer' &&
                $transaction->status === 'processing' &&
                $transaction->payment_status === 'paid' &&
                $transaction->queues()
                ->where('stage', 'washer')
                ->where('status', 'completed')
                ->exists();

            if (!$initialPayment && !$nextDryer) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Transaksi tidak memenuhi syarat konfirmasi.'
                ]);
            }

            // ==========================================
            // VERIFIKASI BERAT AKTUAL
            // ==========================================

            if ($initialPayment) {

                // Gunakan berat yang dikirim dari halaman Transaksi
                // jika pegawai melakukan penyesuaian.
                // Jika tidak ada input, gunakan actual_weight yang sudah
                // tersimpan; jika belum ada, gunakan weight_input pelanggan.
                $actualWeight = $validated['actual_weight']
                    ?? $transaction->actual_weight
                    ?? $transaction->weight_input;

                if (
                    $actualWeight === null ||
                    !is_numeric($actualWeight) ||
                    (float) $actualWeight < 0.1 ||
                    (float) $actualWeight > 8
                ) {
                    throw ValidationException::withMessages([
                        'actual_weight' =>
                        'Berat aktual cucian tidak valid. Pastikan berat berada antara 0,1 sampai 8 kg.'
                    ]);
                }

                $actualWeight = (float) $actualWeight;

                // Batas maksimal Self Service adalah 8 kg.
                // Tidak membandingkan berat dengan kapasitas mesin.
                if ($actualWeight > 8) {
                    throw ValidationException::withMessages([
                        'actual_weight' =>
                        'Self Service maksimal 8 kg untuk satu kali penggunaan.'
                    ]);
                }

                // Simpan berat aktual ke transaksi.
                $transaction->update([
                    'actual_weight' => $actualWeight,
                ]);
            }

            // Pastikan berat aktual sudah tercatat
            // untuk antrean Dryer lanjutan.
            if (
                $nextDryer &&
                $transaction->actual_weight === null
            ) {
                throw ValidationException::withMessages([
                    'actual_weight' =>
                    'Berat aktual transaksi belum tercatat.'
                ]);
            }

            // ==========================================
            // CEK PENGGUNAAN MESIN
            // ==========================================

            $existingUsage = MachineUsage::query()
                ->where('queue_id', $queue->id)
                ->lockForUpdate()
                ->exists();

            if ($existingUsage) {
                throw ValidationException::withMessages([
                    'payment_status' =>
                    'Penggunaan mesin untuk antrean ini sudah tercatat.'
                ]);
            }

            $cashierId = $request->user()->id;

            // ==========================================
            // PEMBAYARAN PERTAMA
            // ==========================================

            if ($initialPayment) {
                $transaction->update([
                    'payment_status' => 'paid',
                    'paid_at' => $now,
                    'received_by' => $cashierId,
                    'verified_by' => $cashierId,
                    'verified_at' => $now,
                    'status' => 'processing',
                ]);
            }

            // ==========================================
            // DURASI PENGGUNAAN MESIN
            // ==========================================

            $duration = SystemSetting::intValue($queue->stage === 'washer' ? 'wash_duration' : 'dry_duration', $queue->stage === 'washer' ? 30 : 30);

            // Antrean langsung diproses.
            $queue->update([
                'status' => 'in_progress',
                'confirmation_required' => false,
                'confirmed_at' => $now,
                'confirmed_by' => $cashierId,
                'started_at' => $now,
                'duration_minutes' => $duration,
            ]);

            // Mesin langsung digunakan.
            $machine->update([
                'status' => 'in_use',
            ]);

            // Catat penggunaan mesin dan mulai timer.
            MachineUsage::create([
                'queue_id' => $queue->id,
                'machine_id' => $machine->id,
                'started_at' => $now,
                'duration_minutes' => $duration,
                'estimated_end_at' => $now->copy()->addMinutes($duration),
                'status' => 'in_progress',
            ]);

            return [
                'payment_verified' => $initialPayment,
                'duration' => $duration,
            ];
        }, 3);

        // Ambil hasil proses database agar bisa digunakan di luar closure.
        $paymentVerified = (bool) $confirmationResult['payment_verified'];
        $duration = (int) $confirmationResult['duration'];

        $transaction->refresh();

        if ($paymentVerified) {
            app(ActivityLogService::class)->record(
                'payment.verified',
                'Pegawai memverifikasi pembayaran transaksi ' . $transaction->transaction_code . '.',
                $transaction,
                ['payment_method' => $transaction->payment_method, 'total_amount' => (float) $transaction->total_amount]
            );
        }

        $activeQueue = $transaction->queues()
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if ($activeQueue) {
            app(ActivityLogService::class)->record(
                'queue.status_changed',
                'Pegawai memulai tahap ' . ucfirst($activeQueue->stage) . ' untuk antrean #' . $activeQueue->queue_number . '.',
                $activeQueue,
                ['status' => 'in_progress', 'stage' => $activeQueue->stage]
            );
        }

        return redirect()
            ->route('cashier.transactions.show', $transaction->id)
            ->with(
                'success',
                'Konfirmasi berhasil. Berat aktual tersimpan, mesin sekarang digunakan dan timer ' . $duration . ' menit telah dimulai.'
            );
    }


    /**
     * Mengarahkan halaman transaksi lama ke halaman Reguler.
     */
    public function index()
    {
        return redirect()->route('cashier.transactions.regular');
    }

    /**
     * Menampilkan detail transaksi.
     */
    public function show($id)
    {
        $transaction = Transaction::with([
            'user:id,name,username,phone',
            'service:id,name,type,price',
            'creator:id,name',
            'verifier:id,name',
            'receiver:id,name',
            'queues.machine:id,machine_code,type',
            'queues.machineUsage',
        ])->findOrFail($id);

        return view(
            'pegawai.transactions.show',
            compact('transaction')
        );
    }
}
