<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $values = SystemSetting::query()->pluck('value', 'key');

        $settings = [
            'queue_grace_period' => (int) ($values['queue_grace_period'] ?? 5),
            'auto_machine_allocation' => filter_var($values['auto_machine_allocation'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'wash_duration' => (int) ($values['wash_duration'] ?? 30),
            'dry_duration' => (int) ($values['dry_duration'] ?? 30),
            'regular_package_weight' => (int) ($values['regular_package_weight'] ?? 8),
            'coin_max_weight' => (int) ($values['coin_max_weight'] ?? 8),
            'stamp_reward_threshold' => (int) ($values['stamp_reward_threshold'] ?? 10),
        ];

        return view('owner.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'queue_grace_period' => ['required', 'integer', 'min:1', 'max:30'],
            'wash_duration' => ['required', 'integer', 'min:1', 'max:180'],
            'dry_duration' => ['required', 'integer', 'min:1', 'max:180'],
            'stamp_reward_threshold' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'queue_grace_period.min' => 'Batas konfirmasi minimal 1 menit.',
            'wash_duration.min' => 'Durasi mesin cuci minimal 1 menit.',
            'dry_duration.min' => 'Durasi mesin pengering minimal 1 menit.',
            'stamp_reward_threshold.min' => 'Ambang stamp minimal 1.',
        ]);

        $oldThreshold = SystemSetting::intValue('stamp_reward_threshold', 10);
        $userId = $request->user()->id;

        DB::transaction(function () use ($validated, $userId) {
            $definitions = [
                'queue_grace_period' => ['queue', 'Batas waktu pelanggan datang setelah dipanggil (menit).'],
                'wash_duration' => ['machine', 'Durasi standar penggunaan mesin cuci (menit).'],
                'dry_duration' => ['machine', 'Durasi standar penggunaan mesin pengering (menit).'],
                'stamp_reward_threshold' => ['reward', 'Jumlah stamp untuk menukarkan reward.'],
            ];

            foreach ($definitions as $key => [$group, $description]) {
                SystemSetting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => (string) $validated[$key],
                        'group' => $group,
                        'description' => $description,
                        'updated_by' => $userId,
                    ]
                );
            }
        });

        if ($oldThreshold !== (int) $validated['stamp_reward_threshold']) {
            app(ActivityLogService::class)->record(
                'reward.settings_updated',
                'Owner mengubah ambang penukaran reward dari ' . $oldThreshold . ' menjadi ' . $validated['stamp_reward_threshold'] . ' stamp.',
                null,
                ['old_threshold' => $oldThreshold, 'new_threshold' => (int) $validated['stamp_reward_threshold']]
            );
        }

        return redirect()
            ->route('owner.settings.index')
            ->with('success', 'Pengaturan sistem berhasil disimpan. Durasi baru berlaku untuk penggunaan mesin berikutnya.');
    }
}
