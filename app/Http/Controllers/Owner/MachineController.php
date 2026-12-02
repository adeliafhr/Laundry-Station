<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Services\ActivityLogService;
use App\Services\QueueAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\NotificationService;


class MachineController extends Controller
{
    // ==========================================
    // MANAJEMEN MESIN
    // ==========================================

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:washer,dryer'],
            'status' => [
                'nullable',
                'in:available,reserved,in_use,maintenance,broken'
            ],
        ]);

        $query = Machine::query()
            ->withCount(['usages', 'maintenances']);

        // PENCARIAN
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('machine_code', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        // FILTER JENIS MESIN
        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        // FILTER STATUS
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $machines = $query
            ->orderBy('machine_code')
            ->paginate(8)
            ->withQueryString();

        // Laporan kendala dari pegawai ditampilkan pada halaman Mesin.
        $maintenanceReports = MachineMaintenance::query()
            ->with(['machine:id,machine_code,type,status', 'reporter:id,name'])
            ->latest('started_at')
            ->paginate(8, ['*'], 'maintenance_page')
            ->withQueryString();

        $activeMaintenanceReports = MachineMaintenance::where('status', 'ongoing')->count();

        // STATISTIK MESIN
        $totalMachines = Machine::count();

        $washerCount = Machine::where('type', 'washer')->count();

        $dryerCount = Machine::where('type', 'dryer')->count();

        $availableCount = Machine::where('status', 'available')->count();

        $reservedCount = Machine::where('status', 'reserved')->count();

        $inUseCount = Machine::where('status', 'in_use')->count();

        $maintenanceCount = Machine::where('status', 'maintenance')->count();

        $brokenCount = Machine::where('status', 'broken')->count();

        return view('owner.machines.index', compact(
            'machines',
            'maintenanceReports',
            'activeMaintenanceReports',
            'totalMachines',
            'washerCount',
            'dryerCount',
            'availableCount',
            'reservedCount',
            'inUseCount',
            'maintenanceCount',
            'brokenCount'
        ));
    }

    // ==========================================
    // TAMBAH MESIN
    // ==========================================

    public function store(Request $request)
    {
        $validated = $request->validate([
            'machine_code' => [
                'required',
                'string',
                'max:30',
                'unique:machines,machine_code'
            ],

            'type' => [
                'required',
                Rule::in(['washer', 'dryer'])
            ],

            'capacity' => [
                'required',
                'numeric',
                'min:0.1',
                'max:999.99'
            ],

            'status' => [
                'required',
                Rule::in([
                    'available',
                    'reserved',
                    'in_use',
                    'maintenance',
                    'broken'
                ])
            ],
        ]);

        // Mesin baru tidak boleh langsung reserved atau in_use.
        if (in_array($validated['status'], ['reserved', 'in_use'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status reserved dan in_use hanya dapat ditentukan oleh sistem antrean.'
            ]);
        }

        Machine::create($validated);

        return back()->with(
            'success',
            'Mesin berhasil ditambahkan.'
        );
    }

    // ==========================================
    // EDIT MESIN
    // ==========================================

    public function update(Request $request, Machine $machine)
    {
        $validated = $request->validate([
            'machine_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('machines', 'machine_code')
                    ->ignore($machine->id)
            ],

            'type' => [
                'required',
                Rule::in(['washer', 'dryer'])
            ],

            'capacity' => [
                'required',
                'numeric',
                'min:0.1',
                'max:999.99'
            ],

            'status' => [
                'required',
                Rule::in([
                    'available',
                    'reserved',
                    'in_use',
                    'maintenance',
                    'broken'
                ])
            ],
        ]);

        DB::transaction(function () use ($machine, $validated) {

            $machine = Machine::query()
                ->lockForUpdate()
                ->findOrFail($machine->id);

            $hasActiveAssignment = $this->hasActiveAssignment($machine);

            // Jenis dan kapasitas tidak boleh diubah
            // ketika mesin sedang memiliki antrean aktif.
            if (
                $hasActiveAssignment &&
                (
                    $machine->type !== $validated['type'] ||
                    (float) $machine->capacity !== (float) $validated['capacity']
                )
            ) {
                throw ValidationException::withMessages([
                    'type' => 'Jenis dan kapasitas mesin tidak dapat diubah ketika mesin sedang direservasi atau digunakan.'
                ]);
            }

            // Validasi perubahan status mesin.
            $this->ensureManualStatusChangeAllowed(
                $machine,
                $validated['status']
            );

            $machine->update($validated);
        });

        return back()->with(
            'success',
            'Data mesin berhasil diperbarui.'
        );
    }

    // ==========================================
    // UBAH STATUS MESIN
    // ==========================================

    public function status(Request $request, Machine $machine)
    {
        $previousStatus = $machine->status;

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'available',
                    'reserved',
                    'in_use',
                    'maintenance',
                    'broken'
                ])
            ],
        ]);

        DB::transaction(function () use ($machine, $validated) {

            $machine = Machine::query()
                ->lockForUpdate()
                ->findOrFail($machine->id);

            $this->ensureManualStatusChangeAllowed(
                $machine,
                $validated['status']
            );

            $machine->update([
                'status' => $validated['status']
            ]);
        });

        if ($previousStatus !== $validated['status']) {
            $machine->refresh();

            app(ActivityLogService::class)->record(
                'machine.status_changed',
                'Owner mengubah status mesin ' . $machine->machine_code . '.',
                $machine,
                ['old_status' => $previousStatus, 'new_status' => $validated['status']]
            );

            if ($validated['status'] === 'maintenance') {
                app(NotificationService::class)->sendToRoleSafely(
                    'cashier',
                    'machine:' . $machine->id . ':status:maintenance:' . $machine->updated_at?->timestamp,
                    'machine_maintenance',
                    'Mesin Masuk Maintenance',
                    'Owner mengubah status mesin ' . $machine->machine_code . ' menjadi maintenance. Mesin tidak dapat menerima antrean baru.',
                    [
                        'url' => route('cashier.machines.index', [], false),
                        'machine_id' => $machine->id,
                    ]
                );
            } elseif ($validated['status'] === 'available') {
                app(NotificationService::class)->sendToRoleSafely(
                    'cashier',
                    'machine:' . $machine->id . ':status:available:' . $machine->updated_at?->timestamp,
                    'machine_available',
                    'Mesin Kembali Tersedia',
                    'Mesin ' . $machine->machine_code . ' kembali tersedia untuk antrean.',
                    [
                        'url' => route('cashier.machines.index', [], false),
                        'machine_id' => $machine->id,
                    ]
                );
            }
        }

        return back()->with(
            'success',
            'Status mesin berhasil diperbarui.'
        );
    }

    /** Owner menutup laporan perbaikan dan mengaktifkan kembali mesin. */
    public function completeMaintenance(Request $request, MachineMaintenance $maintenance)
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($maintenance, $validated) {
            $lockedMaintenance = MachineMaintenance::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            if ($lockedMaintenance->status !== 'ongoing') {
                throw ValidationException::withMessages([
                    'notes' => 'Laporan perbaikan ini sudah diselesaikan.',
                ]);
            }

            $machine = Machine::query()
                ->lockForUpdate()
                ->findOrFail($lockedMaintenance->machine_id);

            $lockedMaintenance->update([
                'status' => 'completed',
                'completed_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $hasOtherMaintenance = $machine->maintenances()
                ->where('status', 'ongoing')
                ->where('id', '!=', $lockedMaintenance->id)
                ->exists();

            $hasActiveUsage = $machine->usages()
                ->where('status', 'in_progress')
                ->exists();

            $hasActiveQueue = $machine->queues()
                ->whereIn('status', ['called', 'in_progress'])
                ->exists();

            if ($hasOtherMaintenance) {
                $status = 'maintenance';
            } elseif ($hasActiveUsage) {
                $status = 'in_use';
            } elseif ($hasActiveQueue) {
                $status = 'reserved';
            } else {
                $status = 'available';
            }

            $machine->update(['status' => $status]);
        });

        $maintenance->refresh()->load('machine');
        app(ActivityLogService::class)->record(
            'machine.status_changed',
            'Owner menyelesaikan perbaikan mesin ' . ($maintenance->machine?->machine_code ?? '-') . '.',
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

        app(QueueAutomationService::class)->dispatchAvailableMachines();

        return back()->with('success', 'Laporan perbaikan ditutup. Status mesin diperbarui sesuai kondisi operasional.');
    }

    // ==========================================
    // VALIDASI PENGGUNAAN AKTIF MESIN
    // ==========================================

    private function hasActiveAssignment(Machine $machine): bool
    {
        $hasActiveUsage = $machine->usages()
            ->where('status', 'in_progress')
            ->exists();

        $hasActiveQueue = $machine->queues()
            ->whereIn('status', [
                'called',
                'in_progress',
            ])
            ->exists();

        return $hasActiveUsage || $hasActiveQueue;
    }

    // ==========================================
    // VALIDASI PERUBAHAN STATUS MANUAL
    // ==========================================

    private function ensureManualStatusChangeAllowed(
        Machine $machine,
        string $newStatus
    ): void {

        // Reserved dan in_use hanya boleh ditentukan sistem.
        if (
            in_array($newStatus, ['reserved', 'in_use'], true) &&
            $newStatus !== $machine->status
        ) {
            throw ValidationException::withMessages([
                'status' => 'Status reserved dan in_use dikelola otomatis oleh sistem antrean.'
            ]);
        }

        // Jika tidak ada perubahan status, tidak perlu pemeriksaan lanjutan.
        if ($newStatus === $machine->status) {
            return;
        }

        // Mesin aktif tidak boleh diubah statusnya secara manual.
        if ($this->hasActiveAssignment($machine)) {
            throw ValidationException::withMessages([
                'status' => 'Status mesin tidak dapat diubah karena masih memiliki antrean atau penggunaan aktif.'
            ]);
        }

        // Mesin dengan perawatan aktif tidak boleh dijadikan available.
        $hasMaintenance = $machine->maintenances()
            ->where('status', 'ongoing')
            ->exists();

        if ($hasMaintenance && $newStatus !== 'maintenance') {
            throw ValidationException::withMessages([
                'status' => 'Mesin masih memiliki perawatan yang belum diselesaikan.'
            ]);
        }
    }

    // ==========================================
    // HAPUS MESIN
    // ==========================================

    public function destroy(Machine $machine)
    {
        // Cek riwayat penggunaan mesin.
        if ($machine->usages()->exists()) {
            return back()->with(
                'error',
                'Mesin tidak dapat dihapus karena sudah memiliki riwayat penggunaan.'
            );
        }

        // Cek riwayat perawatan mesin.
        if ($machine->maintenances()->exists()) {
            return back()->with(
                'error',
                'Mesin tidak dapat dihapus karena sudah memiliki riwayat perawatan.'
            );
        }

        // Cek riwayat dan antrean yang terhubung dengan mesin.
        if ($machine->queues()->exists()) {
            return back()->with(
                'error',
                'Mesin tidak dapat dihapus karena masih memiliki riwayat antrean.'
            );
        }

        $machine->delete();

        return back()->with(
            'success',
            'Mesin berhasil dihapus.'
        );
    }
}
