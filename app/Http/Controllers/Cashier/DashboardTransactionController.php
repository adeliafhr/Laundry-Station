<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\StampRewardService;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\NotificationService;

class DashboardTransactionController extends Controller
{
    public function __construct(
        private readonly StampRewardService $stampRewardService
    ) {}

    /** Pencarian pelanggan aktif untuk form transaksi dashboard pegawai. */
    public function searchCustomers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);

        $customers = User::query()
            ->where('role', 'customer')
            ->where('is_active', true)
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get([
                'id',
                'name',
                'username',
                'phone',
                'stamps',
                'free_wash_balance',
            ]);

        return response()->json($customers);
    }

    /**
     * Membuat transaksi pelanggan melalui form dashboard pegawai.
     * Stamp akan diberikan kepada pelanggan pemilik transaksi setelah
     * transaksi benar-benar selesai, bukan saat transaksi dibuat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:users,id'],
            'service_type' => ['required', 'in:regular,coin'],
            'service_id' => ['required', 'integer', 'exists:services,id'],

            // Mendukung kedua nama field agar kompatibel dengan form lama/baru.
            'weight_input' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:100'],

            'piece_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'use_reward' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_id.required' => 'Pilih pelanggan terlebih dahulu.',
            'customer_id.exists' => 'Pelanggan tidak ditemukan.',
            'service_type.required' => 'Pilih jenis layanan terlebih dahulu.',
            'service_type.in' => 'Jenis layanan tidak valid.',
            'service_id.required' => 'Pilih layanan laundry terlebih dahulu.',
            'service_id.exists' => 'Layanan tidak ditemukan.',
            'weight_input.numeric' => 'Berat cucian harus berupa angka.',
            'weight.numeric' => 'Berat cucian harus berupa angka.',
            'weight_input.min' => 'Berat minimal 0,1 kg.',
            'weight.min' => 'Berat minimal 0,1 kg.',
            'weight_input.max' => 'Berat maksimal 100 kg.',
            'weight.max' => 'Berat maksimal 100 kg.',
        ]);

        $weightValue = $validated['weight_input'] ?? $validated['weight'] ?? null;

        if ($weightValue === null) {
            throw ValidationException::withMessages([
                'weight_input' => 'Masukkan berat cucian terlebih dahulu.',
            ]);
        }

        $weight = (float) $weightValue;
        $serviceType = $validated['service_type'];
        $useReward = (bool) ($validated['use_reward'] ?? false);

        $customer = User::query()
            ->where('role', 'customer')
            ->where('is_active', true)
            ->find($validated['customer_id']);

        if (!$customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Pelanggan tidak aktif atau tidak ditemukan.',
            ]);
        }

        $service = Service::query()
            ->whereKey($validated['service_id'])
            ->where('type', $serviceType)
            ->where('is_active', true)
            ->first();

        if (!$service) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan tidak aktif atau tidak sesuai jenis transaksi.',
            ]);
        }

        if ($serviceType === 'coin' && $weight > 8) {
            throw ValidationException::withMessages([
                'weight_input' => 'Self Service maksimal 8 kg untuk satu kali penggunaan.',
            ]);
        }

        if ($useReward && !$this->stampRewardService->isFreeWashEligible($service)) {
            throw ValidationException::withMessages([
                'use_reward' => 'Reward hanya dapat digunakan untuk layanan Self Service Cuci Saja.',
            ]);
        }

        // Menentukan antrean awal Self Service.
        $initialQueueStage = null;

        if ($serviceType === 'coin') {
            $serviceName = mb_strtolower(
                trim(preg_replace('/\s+/', ' ', $service->name))
            );

            $initialQueueStage = match ($serviceName) {
                'cuci saja', 'cuci saja (basah)', 'cuci basah' => 'washer',
                'kering saja' => 'dryer',
                'cuci kering', 'cuci + kering', 'cuci dan kering' => 'washer',
                default => null,
            };

            if (!$initialQueueStage) {
                throw ValidationException::withMessages([
                    'service_id' => 'Nama layanan Self Service tidak dikenali.',
                ]);
            }
        }

        // Perhitungan harga mengikuti aturan transaksi yang sudah berjalan.
        $normalizedServiceName = mb_strtolower(trim($service->name));
        $isPerKg = $serviceType === 'regular' && $normalizedServiceName === 'setrika per kg';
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
            $request,
            $customer,
            $service,
            $validated,
            $weight,
            $subtotal,
            $serviceType,
            $initialQueueStage,
            $useReward
        ) {
            $redemption = $useReward
                ? $this->stampRewardService->consumeFreeWash($customer)
                : null;

            do {
                $code = 'LS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            } while (Transaction::query()->where('transaction_code', $code)->exists());

            $transaction = Transaction::create([
                'transaction_code' => $code,
                'user_id' => $customer->id,
                'service_id' => $service->id,
                'created_by' => $request->user()->id,
                'reward_redemption_id' => $redemption?->id,
                'weight_input' => $weight,
                'actual_weight' => null,
                'piece_count' => $validated['piece_count'] ?? null,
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

            // Stamp diberikan pada tahap penyelesaian transaksi,
            // bukan ketika transaksi baru dibuat.

            return $transaction;
        }, 3);

        app(ActivityLogService::class)->record(
            'transaction.created',
            'Pegawai membuat transaksi ' . $transaction->transaction_code . ' untuk ' . $customer->name . '.',
            $transaction,
            ['transaction_code' => $transaction->transaction_code, 'customer_id' => $customer->id]
        );

        // Jika pegawai menggunakan voucher pelanggan, beri tahu pelanggan
        // setelah transaksi berhasil dibuat dan voucher benar-benar terpakai.
        if ($useReward && $transaction->reward_redemption_id) {
            app(NotificationService::class)->sendOnceSafely(
                $customer,
                'reward:redemption:' . $transaction->reward_redemption_id . ':used',
                'reward_used',
                'Reward Cuci Saja Digunakan',
                'Voucher reward Cuci Saja kamu berhasil digunakan oleh pegawai untuk transaksi ' . $transaction->transaction_code . '. Transaksi ini gratis dan antreannya akan diproses sesuai urutan.',
                [
                    'url' => route('customer.history.index', [], false),
                    'transaction_id' => $transaction->id,
                    'redemption_id' => $transaction->reward_redemption_id,
                ]
            );
        }

        $message = 'Transaksi berhasil dibuat dengan kode ' . $transaction->transaction_code;

        if ($useReward) {
            $message .= '. Satu reward Cuci Saja gratis telah digunakan.';
        }

        return redirect()
            ->route('cashier.dashboard')
            ->with('success', $message);
    }
}
