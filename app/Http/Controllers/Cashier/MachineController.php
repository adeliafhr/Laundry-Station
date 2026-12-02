<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Services\QueueAutomationService;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\NotificationService;


class MachineController extends Controller
{
    /**
     * Halaman monitoring mesin pegawai.
     */
    public function index(Request $request)
    {
        // Validasi filter.
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'type' => [
                'nullable',
                'in:washer,dryer',
            ],

            'status' => [
                'nullable',
                'in:available,reserved,in_use,maintenance,broken',
            ],
        ]);

        // Query mesin.
        $query = Machine::with([

            // Penggunaan mesin yang sedang berlangsung.
            'usages' => function ($q) {

                $q->where('status', 'in_progress')
                    ->with([
                        'queue.transaction.user',
                        'queue.transaction.service',
                    ]);
            },

            // Antrean aktif pada mesin.
            // called = mesin direservasi.
            // in_progress = mesin sedang digunakan.
            'queues' => function ($q) {

                $q->whereIn('status', [
                    'called',
                    'in_progress',
                ])
                    ->with([
                        'transaction.user',
                        'transaction.service',
                    ]);
            },

            // Maintenance aktif.
            'maintenances' => function ($q) {

                $q->where('status', 'ongoing')
                    ->with('reporter');
            },

        ]);

        // Pencarian kode mesin.
        if (!empty($validated['search'])) {

            $query->where(
                'machine_code',
                'like',
                '%' . $validated['search'] . '%'
            );
        }

        // Filter jenis mesin.
        if (!empty($validated['type'])) {

            $query->where(
                'type',
                $validated['type']
            );
        }

        // Filter status mesin.
        if (!empty($validated['status'])) {

            $query->where(
                'status',
                $validated['status']
            );
        }

        // Urutan Washer kemudian Dryer.
        $machines = $query
            ->orderByRaw("
                CASE
                    WHEN type = 'washer' THEN 1
                    WHEN type = 'dryer' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('machine_code')
            ->paginate(12)
            ->withQueryString();

        // Statistik mesin.
        $statistics = [

            'total' => Machine::count(),

            'available' => Machine::where(
                'status',
                'available'
            )->count(),

            'reserved' => Machine::where(
                'status',
                'reserved'
            )->count(),

            'in_use' => Machine::where(
                'status',
                'in_use'
            )->count(),

            'maintenance' => Machine::where(
                'status',
                'maintenance'
            )->count(),

            'broken' => Machine::where(
                'status',
                'broken'
            )->count(),
        ];

        // Riwayat laporan kendala mesin.
        $maintenanceReports = MachineMaintenance::with([
            'machine',
            'reporter',
        ])
            ->latest()
            ->paginate(8, ['*'], 'maintenance_page')
            ->withQueryString();

        return view('pegawai.machines.index', compact(
            'machines',
            'statistics',
            'maintenanceReports'
        ));
    }


    /**
     * Melaporkan kendala mesin.
     */
    public function storeMaintenance(
        Request $request,
        Machine $machine
    ) {
        $validated = $request->validate([
            'problem_description' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $previousMachineStatus = $machine->status;

        DB::transaction(function () use (
            $request,
            $machine,
            $validated
        ) {

            $machine = Machine::lockForUpdate()
                ->findOrFail($machine->id);

            // Cek laporan maintenance aktif.
            if (
                $machine->maintenances()
                ->where('status', 'ongoing')
                ->exists()
            ) {

                throw ValidationException::withMessages([
                    'problem_description' =>
                    'Mesin masih memiliki laporan kendala yang belum selesai.',
                ]);
            }

            // Mesin tidak boleh dilaporkan jika:
            // 1. Sedang digunakan.
            // 2. Sedang direservasi.
            if (
                $machine->usages()
                ->where('status', 'in_progress')
                ->exists()

                ||

                $machine->queues()
                ->whereIn('status', [
                    'called',
                    'in_progress',
                ])
                ->exists()
            ) {

                throw ValidationException::withMessages([
                    'problem_description' =>
                    'Mesin masih memiliki penggunaan atau reservasi aktif. Selesaikan penggunaan mesin terlebih dahulu.',
                ]);
            }

            // Buat laporan kendala.
            MachineMaintenance::create([
                'machine_id' => $machine->id,
                'reported_by' => $request->user()->id,
                'problem_description' =>
                $validated['problem_description'],
                'started_at' => now(),
                'status' => 'ongoing',
            ]);

            // Ubah status mesin.
            $machine->update([
                'status' => 'maintenance',
            ]);
        });

        $machine->refresh();

        $maintenance = $machine->maintenances()
            ->where('status', 'ongoing')
            ->latest()
            ->first();

        if ($maintenance) {
            $notificationService = app(NotificationService::class);

            // Owner menerima dua kejadian berbeda sesuai ketentuan:
            // laporan kerusakan diterima dan mesin berubah menjadi maintenance.
            $notificationService->sendToRoleSafely(
                'owner',
                'maintenance:report:' . $maintenance->id . ':submitted',
                'maintenance_reported',
                'Laporan Kerusakan Mesin',
                'Pegawai ' . $request->user()->name . ' melaporkan kendala pada mesin ' . $machine->machine_code . ': ' . $maintenance->problem_description,
                [
                    'url' => route('owner.machines.index', [], false),
                    'machine_id' => $machine->id,
                    'maintenance_id' => $maintenance->id,
                ]
            );

            $notificationService->sendToRoleSafely(
                'owner',
                'machine:' . $machine->id . ':maintenance:' . $maintenance->id,
                'machine_maintenance',
                'Mesin Masuk Maintenance',
                'Mesin ' . $machine->machine_code . ' otomatis berubah menjadi maintenance setelah pegawai melaporkan kendala.',
                [
                    'url' => route('owner.machines.index', [], false),
                    'machine_id' => $machine->id,
                    'maintenance_id' => $maintenance->id,
                ]
            );

            // Pegawai lain perlu mengetahui mesin tidak dapat menerima antrean.
            $notificationService->sendToRoleSafely(
                'cashier',
                'machine:' . $machine->id . ':maintenance:' . $maintenance->id,
                'machine_maintenance',
                'Mesin Masuk Maintenance',
                'Mesin ' . $machine->machine_code . ' sedang maintenance dan tidak dapat menerima antrean baru.',
                [
                    'url' => route('cashier.machines.index', [], false),
                    'machine_id' => $machine->id,
                    'maintenance_id' => $maintenance->id,
                ]
            );
        }

        app(ActivityLogService::class)->record(
            'machine.status_changed',
            'Pegawai melaporkan kerusakan mesin ' . $machine->machine_code . '; status mesin diubah menjadi perawatan.',
            $machine,
            ['old_status' => $previousMachineStatus, 'new_status' => 'maintenance', 'maintenance_id' => $maintenance?->id]
        );

        return redirect()
            ->route('cashier.machines.index')
            ->with(
                'success',
                'Laporan kendala mesin berhasil dibuat.'
            );
    }


    /**
     * Menyelesaikan laporan perbaikan mesin.
     */
    public function completeMaintenance(
        Request $request,
        MachineMaintenance $maintenance
    ) {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $maintenance,
            $validated
        ) {

            $maintenance = MachineMaintenance::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            if ($maintenance->status !== 'ongoing') {

                throw ValidationException::withMessages([
                    'notes' =>
                    'Laporan kendala ini sudah diselesaikan.',
                ]);
            }

            $machine = Machine::lockForUpdate()
                ->findOrFail($maintenance->machine_id);

            // Selesaikan maintenance.
            $maintenance->update([
                'status' => 'completed',
                'completed_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Periksa maintenance lain.
            $hasOtherMaintenance = $machine->maintenances()
                ->where('status', 'ongoing')
                ->where('id', '!=', $maintenance->id)
                ->exists();

            // Periksa penggunaan aktif.
            $hasActiveUsage = $machine->usages()
                ->where('status', 'in_progress')
                ->exists();

            // Periksa reservasi atau antrean aktif.
            $hasActiveQueue = $machine->queues()
                ->whereIn('status', [
                    'called',
                    'in_progress',
                ])
                ->exists();

            // Tentukan status mesin terbaru.
            if ($hasOtherMaintenance) {

                $status = 'maintenance';
            } elseif ($hasActiveUsage) {

                $status = 'in_use';
            } elseif ($hasActiveQueue) {

                $status = 'reserved';
            } else {

                $status = 'available';
            }

            $machine->update([
                'status' => $status,
            ]);
        });

        $maintenance->refresh()->load('machine');
        app(ActivityLogService::class)->record(
            'machine.status_changed',
            'Pegawai menyelesaikan laporan perbaikan mesin ' . ($maintenance->machine?->machine_code ?? '-') . '.',
            $maintenance,
            ['maintenance_status' => 'completed']
        );

        if ($maintenance->machine?->status === 'available') {
            app(NotificationService::class)->sendToRoleSafely(
                'cashier',
                'machine:' . $maintenance->machine_id . ':available:maintenance:' . $maintenance->id,
                'machine_available',
                'Mesin Kembali Tersedia',
                'Mesin ' . $maintenance->machine->machine_code . ' sudah selesai diperbaiki dan kembali tersedia untuk antrean.',
                [
                    'url' => route('cashier.machines.index', [], false),
                    'machine_id' => $maintenance->machine_id,
                    'maintenance_id' => $maintenance->id,
                ]
            );
        }

        // Setelah maintenance selesai,
        // sistem mencari antrean berikutnya.
        app(QueueAutomationService::class)
            ->dispatchAvailableMachines();

        return redirect()
            ->route('cashier.machines.index')
            ->with(
                'success',
                'Kendala mesin berhasil diselesaikan.'
            );
    }
}
