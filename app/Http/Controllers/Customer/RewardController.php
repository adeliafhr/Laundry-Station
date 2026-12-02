<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\StampRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\NotificationService;


class RewardController extends Controller
{
    public function __construct(
        private readonly StampRewardService $stampRewardService
    ) {}

    /**
     * Tukarkan 10 stamp menjadi 1 voucher gratis,
     * lalu langsung arahkan ke halaman transaksi
     * Self Service Cuci Saja.
     */
    public function redeem(Request $request): RedirectResponse
    {
        $redemption = $this->stampRewardService->redeem($request->user());

        $freeWashService = Service::query()
            ->where('type', 'coin')
            ->where('is_active', true)
            ->get()
            ->first(function (Service $service) {
                return $this->stampRewardService->isFreeWashEligible($service);
            });

        $targetUrl = $freeWashService
            ? route('customer.transactions.create', [
                'service_type' => 'coin',
                'service_id' => $freeWashService->id,
                'use_reward' => 1,
                'from_reward' => 1,
            ], false)
            : route('customer.dashboard', [], false);

        app(NotificationService::class)->sendOnceSafely(
            $request->user(),
            'reward:redemption:' . $redemption->id . ':redeemed',
            'reward_redeemed',
            'Reward Berhasil Ditukarkan',
            'Sebanyak ' . (int) $redemption->stamps_used . ' stamp berhasil ditukar menjadi voucher Self Service Cuci Saja gratis.',
            [
                'url' => $targetUrl,
                'redemption_id' => $redemption->id,
                'stamps_used' => (int) $redemption->stamps_used,
            ]
        );

        if (!$freeWashService) {
            return redirect()
                ->to('/customer/dashboard')
                ->with('success', 'Stamp berhasil ditukar, tetapi layanan Self Service Cuci Saja belum tersedia.');
        }

        return redirect()->to('/customer/transaksi?' . http_build_query([
            'service_type' => 'coin',
            'service_id'   => $freeWashService->id,
            'use_reward'   => 1,
            'from_reward'  => 1,
        ]))->with(
            'success',
            'Berhasil menukar 10 stamp. Silakan lanjutkan membuat transaksi Self Service Cuci Saja gratis.'
        );
    }
}
