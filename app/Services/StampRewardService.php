<?php

namespace App\Services;

use App\Models\RewardRedemption;
use App\Models\Service;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StampRewardService
{
    /**
     * Hari stamp mengikuti kalender operasional Indonesia (WIB).
     * Timestamp transaksi tetap disimpan mengikuti timezone aplikasi.
     */
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';


    /**
     * Memberikan satu stamp setelah transaksi benar-benar selesai.
     *
     * Maksimal satu stamp untuk satu pelanggan dalam satu tanggal WIB.
     * Harus dipanggil di dalam DB::transaction().
     */
    public function awardForCompletedTransaction(Transaction $transaction): bool
    {
        $completedStatuses = [
            'completed',
            'complete',
            'selesai',
        ];

        $status = strtolower(trim((string) $transaction->status));

        // Pastikan transaksi benar-benar selesai.
        if (
            !$transaction->user_id ||
            !$transaction->completed_at ||
            !in_array($status, $completedStatuses, true) ||
            !is_null($transaction->reward_redemption_id) ||
            strtolower(trim((string) $transaction->payment_method)) === 'reward' ||
            (float) $transaction->total_amount <= 0
        ) {
            return false;
        }

        // Kunci data pelanggan agar tidak terjadi penambahan stamp bersamaan.
        $user = User::query()
            ->whereKey($transaction->user_id)
            ->lockForUpdate()
            ->first();

        if (!$user || $user->role !== 'customer') {
            return false;
        }

        // Tanggal stamp berdasarkan waktu penyelesaian transaksi (WIB).
        $completedAt = Carbon::parse($transaction->completed_at)
            ->timezone(self::BUSINESS_TIMEZONE);

        $stampDate = $completedAt->toDateString();
        $timestamp = now();

        // Unique index user_id + stamp_date mencegah stamp ganda.
        $inserted = DB::table('stamp_histories')->insertOrIgnore([
            'user_id' => $user->id,
            'transaction_id' => $transaction->id,
            'stamp_date' => $stampDate,
            'stamp_value' => 1,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        if ($inserted !== 1) {
            return false;
        }

        // Tambahkan saldo stamp pelanggan.
        $previousStamps = max(0, (int) $user->stamps);
        $newStamps = $previousStamps + 1;

        $user->stamps = $newStamps;
        $user->save();

        // Notifikasi dibuat setelah stamp benar-benar berhasil ditambahkan.
        // sendOnceSafely menjaga agar kegagalan notifikasi tidak membatalkan stamp.
        $notificationService = app(NotificationService::class);

        $notificationService->sendOnceSafely(
            $user,
            'stamp:earned:transaction:' . $transaction->id,
            'stamp_earned',
            'Kamu Mendapatkan 1 Stamp',
            'Kamu mendapatkan 1 stamp dari transaksi ' . $transaction->transaction_code . '. Total stamp kamu sekarang ' . $newStamps . '.',
            [
                'url' => route('customer.dashboard', [], false),
                'transaction_id' => $transaction->id,
                'stamps' => $newStamps,
            ]
        );

        $stampTarget = $this->stampTarget();

        if (
            $previousStamps < $stampTarget &&
            $newStamps >= $stampTarget
        ) {
            $notificationService->sendOnceSafely(
                $user,
                'stamp:target-reached:transaction:' . $transaction->id,
                'stamp_target_reached',
                'Selamat! Stamp Kamu Sudah Cukup',
                'Kamu sudah mengumpulkan ' . $stampTarget . ' stamp. Sekarang kamu bisa menukarkannya dengan voucher Self Service Cuci Saja gratis.',
                [
                    'url' => route('customer.dashboard', [], false),
                    'transaction_id' => $transaction->id,
                    'stamps' => $newStamps,
                    'stamp_target' => $stampTarget,
                ]
            );
        }

        return true;
    }


    /**
     * Tukarkan sejumlah stamp menjadi satu voucher Self Service Cuci Saja.
     */
    public function redeem(User $user): RewardRedemption
    {
        $stampTarget = $this->stampTarget();

        return DB::transaction(function () use ($user, $stampTarget) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($lockedUser->role !== 'customer' || !$lockedUser->is_active) {
                throw ValidationException::withMessages([
                    'stamps' => 'Akun pelanggan tidak aktif dan tidak dapat menukar reward.',
                ]);
            }

            if ((int) $lockedUser->stamps < $stampTarget) {
                throw ValidationException::withMessages([
                    'stamps' => "Stamp belum cukup. Kumpulkan minimal {$stampTarget} stamp untuk menukar reward.",
                ]);
            }

            $redemption = RewardRedemption::create([
                'user_id' => $lockedUser->id,
                'stamps_used' => $stampTarget,
                'status' => 'available',
                'redeemed_at' => now(),
                'used_at' => null,
            ]);

            $lockedUser->stamps = (int) $lockedUser->stamps - $stampTarget;
            $lockedUser->free_wash_balance = RewardRedemption::query()
                ->where('user_id', $lockedUser->id)
                ->where('status', 'available')
                ->count();
            $lockedUser->save();

            return $redemption;
        }, 3);
    }

    /**
     * Ambil dan tandai satu voucher gratis sebagai terpakai.
     * Panggil dari dalam transaksi database saat transaksi Cuci Saja dibuat.
     */
    public function consumeFreeWash(User $user): RewardRedemption
    {
        $lockedUser = User::query()
            ->lockForUpdate()
            ->findOrFail($user->id);

        if ($lockedUser->role !== 'customer' || !$lockedUser->is_active) {
            throw ValidationException::withMessages([
                'use_reward' => 'Akun pelanggan tidak dapat menggunakan reward.',
            ]);
        }

        $redemption = RewardRedemption::query()
            ->where('user_id', $lockedUser->id)
            ->where('status', 'available')
            ->orderBy('redeemed_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (!$redemption || (int) $lockedUser->free_wash_balance < 1) {
            throw ValidationException::withMessages([
                'use_reward' => 'Reward gratis tidak tersedia. Silakan muat ulang halaman dan periksa saldo reward.',
            ]);
        }

        $redemption->update([
            'status' => 'used',
            'used_at' => now(),
        ]);

        // Sinkronkan saldo dengan jumlah voucher yang masih tersedia.
        $lockedUser->free_wash_balance = RewardRedemption::query()
            ->where('user_id', $lockedUser->id)
            ->where('status', 'available')
            ->count();
        $lockedUser->save();

        return $redemption;
    }

    /**
     * Reward hanya berlaku untuk layanan Self Service Cuci Saja.
     */
    public function isFreeWashEligible(Service $service): bool
    {
        if ($service->type !== 'coin') {
            return false;
        }

        $normalizedName = mb_strtolower(
            trim(preg_replace('/\s+/', ' ', $service->name))
        );

        return in_array($normalizedName, [
            'cuci saja',
            'cuci saja (basah)',
            'cuci basah',
        ], true);
    }

    public function stampTarget(): int
    {
        return max(
            (int) (SystemSetting::query()
                ->where('key', 'stamp_reward_threshold')
                ->value('value') ?? 10),
            1
        );
    }
}
