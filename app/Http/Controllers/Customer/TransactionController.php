<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\SystemSetting;
use App\Services\StampRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Services\NotificationService;

class TransactionController extends Controller
{
    public function __construct(
        private readonly StampRewardService $stampRewardService
    ) {}

    /** Menampilkan form transaksi customer. */
    public function create(Request $request): View
    {
        $user = $request->user();

        $regularServices = Service::query()
            ->where('type', 'regular')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selfServices = Service::query()
            ->where('type', 'coin')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $stampTarget = $this->stampRewardService->stampTarget();
        $currentStamps = max(0, (int) ($user->stamps ?? 0));
        $freeWashBalance = max(0, (int) ($user->free_wash_balance ?? 0));

        $rewardEligibleService = $selfServices->first(
            fn(Service $service) => $this->stampRewardService->isFreeWashEligible($service)
        );

        $defaultServiceType = $request->get('service_type', 'regular');
        $defaultServiceId = (int) $request->get('service_id', 0);
        $autoUseReward = $request->boolean('use_reward');
        $fromReward = $request->boolean('from_reward');

        // Jika datang dari tombol redeem, paksa ke Self Service + Cuci Saja.
        if ($fromReward && $rewardEligibleService) {
            $defaultServiceType = 'coin';
            $defaultServiceId = $rewardEligibleService->id;
            $autoUseReward = true;
        }

        return view('customer.transactions.create', compact(
            'user',
            'regularServices',
            'selfServices',
            'stampTarget',
            'currentStamps',
            'freeWashBalance',
            'rewardEligibleService',
            'defaultServiceType',
            'defaultServiceId',
            'autoUseReward'
        ));
    }

    /**
     * Membuat transaksi pelanggan.
     *
     * Stamp diberikan setelah transaksi benar-benar selesai,
     * maksimal satu stamp per pelanggan per tanggal WIB.
     * Reward hanya dapat digunakan untuk Self Service Cuci Saja.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_type' => ['required', 'in:regular,coin'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'use_reward' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'service_type.required' => 'Pilih jenis layanan terlebih dahulu.',
            'service_type.in' => 'Jenis layanan tidak valid.',
            'service_id.required' => 'Pilih layanan laundry terlebih dahulu.',
            'service_id.exists' => 'Layanan tidak ditemukan.',
            'weight.required' => 'Masukkan berat cucian terlebih dahulu.',
            'weight.numeric' => 'Berat cucian harus berupa angka.',
            'weight.min' => 'Berat minimal 0,1 kg.',
            'weight.max' => 'Berat maksimal 100 kg.',
        ]);

        $user = $request->user();

        $service = Service::query()
            ->whereKey($validated['service_id'])
            ->where('type', $validated['service_type'])
            ->where('is_active', true)
            ->first();

        if (!$service) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan tidak aktif atau tidak sesuai dengan jenis transaksi.',
            ]);
        }

        $weight = (float) $validated['weight'];
        $serviceType = $validated['service_type'];
        $useReward = (bool) ($validated['use_reward'] ?? false);

        if ($serviceType === 'coin' && $weight > 8) {
            throw ValidationException::withMessages([
                'weight' => 'Self Service maksimal 8 kg untuk satu kali penggunaan.',
            ]);
        }

        if ($useReward && !$this->stampRewardService->isFreeWashEligible($service)) {
            throw ValidationException::withMessages([
                'use_reward' => 'Reward hanya dapat digunakan untuk layanan Self Service Cuci Saja.',
            ]);
        }

        // Menentukan tahap antrean awal Self Service.
        $initialQueueStage = null;

        if ($serviceType === 'coin') {
            $serviceName = mb_strtolower(
                trim(preg_replace('/\s+/', ' ', $service->name))
            );

            $initialQueueStage = match ($serviceName) {
                'cuci saja',
                'cuci saja (basah)',
                'cuci basah' => 'washer',

                'kering saja' => 'dryer',

                'cuci kering',
                'cuci + kering',
                'cuci dan kering' => 'washer',

                default => null,
            };

            if (!$initialQueueStage) {
                throw ValidationException::withMessages([
                    'service_id' => 'Nama layanan Self Service tidak dikenali.',
                ]);
            }
        }

        // Perhitungan harga mengikuti aturan transaksi yang sudah ada.
        $isPerKg = (
            $serviceType === 'regular' &&
            mb_strtolower(trim($service->name)) === 'setrika per kg'
        );

        $price = (float) $service->price;

        if ($isPerKg) {
            $subtotal = $price * $weight;
        } elseif ($serviceType === 'regular') {
            $subtotal = $price * (int) ceil($weight / 8);
        } else {
            $subtotal = $price;
        }

        $subtotal = round($subtotal, 2);

        $transaction = DB::transaction(function () use (
            $user,
            $service,
            $validated,
            $weight,
            $subtotal,
            $serviceType,
            $initialQueueStage,
            $useReward
        ) {
            // Kunci voucher sebelum transaksi dibuat agar tidak bisa dipakai dua kali.
            $redemption = $useReward
                ? $this->stampRewardService->consumeFreeWash($user)
                : null;

            do {
                $code = 'LS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            } while (Transaction::query()->where('transaction_code', $code)->exists());

            $transaction = Transaction::create([
                'transaction_code' => $code,
                'user_id' => $user->id,
                'service_id' => $service->id,
                'created_by' => $user->id,
                'reward_redemption_id' => $redemption?->id,
                'weight_input' => $weight,
                'actual_weight' => null,
                'piece_count' => null,
                'subtotal' => $subtotal,
                'discount_amount' => $useReward ? $subtotal : 0,
                'total_amount' => $useReward ? 0 : $subtotal,
                'payment_method' => $useReward ? 'reward' : 'cash',
                'payment_status' => $useReward ? 'paid' : 'unpaid',
                'paid_at' => $useReward ? now() : null,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'submitted_at' => now(),
            ]);

            // Buat antrean awal hanya untuk Self Service.
            if ($serviceType === 'coin') {
                $queueDate = today()->toDateString();

                $lastQueueNumber = Queue::query()
                    ->where('queue_date', $queueDate)
                    ->where('stage', $initialQueueStage)
                    ->lockForUpdate()
                    ->max('queue_number');

                Queue::create([
                    'transaction_id' => $transaction->id,
                    'machine_id' => null,
                    'queue_date' => $queueDate,
                    'queue_number' => ($lastQueueNumber ?? 0) + 1,
                    'stage' => $initialQueueStage,
                    'status' => 'waiting',
                    'confirmation_required' => true,
                    'duration_minutes' => SystemSetting::intValue($initialQueueStage === 'washer' ? 'wash_duration' : 'dry_duration', $initialQueueStage === 'washer' ? 30 : 30),
                ]);
            }

            // Stamp belum diberikan di tahap pembuatan transaksi.
            // Pemberian stamp dilakukan setelah transaksi berstatus completed.

            return $transaction;
        }, 3);

        // Beri tahu Pegawai ketika pelanggan membuat transaksi baru.
        // Pembuatan notifikasi dilakukan setelah transaksi utama berhasil commit.
        $notificationService = app(NotificationService::class);

        if ($useReward) {
            $employeeTitle = 'Pesanan Reward Baru';
            $employeeType = 'transaction_reward_created';
            $employeeMessage = 'Pelanggan ' . $user->name . ' membuat pesanan Self Service Cuci Saja menggunakan voucher reward gratis. Periksa transaksi dan antreannya.';
        } elseif ($serviceType === 'regular') {
            $employeeTitle = 'Transaksi Reguler Baru';
            $employeeType = 'transaction_created_regular';
            $employeeMessage = 'Pelanggan ' . $user->name . ' membuat pesanan Reguler / Drop Off. Periksa transaksi untuk proses penerimaan cucian.';
        } else {
            $employeeTitle = 'Transaksi Self Service Baru';
            $employeeType = 'transaction_created_coin';
            $employeeMessage = 'Pelanggan ' . $user->name . ' membuat pesanan Self Service / Coin (' . $service->name . '). Pantau antrean dan lakukan konfirmasi ketika pelanggan datang.';
        }

        $notificationService->sendToRoleSafely(
            'cashier',
            'transaction:' . $transaction->id . ':created',
            $employeeType,
            $employeeTitle,
            $employeeMessage,
            [
                'url' => route('cashier.transactions.show', $transaction->id, false),
                'transaction_id' => $transaction->id,
                'transaction_code' => $transaction->transaction_code,
                'customer_id' => $user->id,
                'service_type' => $serviceType,
            ]
        );

        // Pelanggan hanya diberi notifikasi reward ketika voucher benar-benar
        // digunakan. Pembuatan transaksi biasa tidak menghasilkan notifikasi.
        if ($useReward && $transaction->reward_redemption_id) {
            $notificationService->sendOnceSafely(
                $user,
                'reward:redemption:' . $transaction->reward_redemption_id . ':used',
                'reward_used',
                'Reward Cuci Saja Digunakan',
                'Voucher reward Cuci Saja kamu berhasil digunakan untuk transaksi ' . $transaction->transaction_code . '. Transaksi ini gratis dan antreannya akan diproses sesuai urutan.',
                [
                    'url' => route('customer.history.index', [], false),
                    'transaction_id' => $transaction->id,
                    'redemption_id' => $transaction->reward_redemption_id,
                ]
            );
        }

        $message = 'Pesanan berhasil dibuat dengan kode ' . $transaction->transaction_code;

        if ($useReward) {
            $message .= '. Satu reward Cuci Saja gratis telah digunakan.';
        }

        return redirect()
            ->route('customer.dashboard')
            ->with('success', $message);
    }
}
