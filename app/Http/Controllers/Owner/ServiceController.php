<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    // ==========================================
    // DAFTAR LAYANAN
    // ==========================================

    public function index(Request $request)
    {
        $query = Service::query();

        // PENCARIAN
        if ($request->filled('search')) {
            $query->where(
                'name',
                'like',
                '%' . $request->search . '%'
            );
        }

        // FILTER TIPE
        if (in_array($request->type, ['regular', 'coin'])) {
            $query->where('type', $request->type);
        }

        // FILTER STATUS
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $services = $query
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // STATISTIK
        $totalServices = Service::count();

        $regularServices = Service::where('type', 'regular')->count();

        $coinServices = Service::where('type', 'coin')->count();

        $activeServices = Service::where('is_active', true)->count();

        return view('owner.services.index', compact(
            'services',
            'totalServices',
            'regularServices',
            'coinServices',
            'activeServices'
        ));
    }

    // ==========================================
    // ATURAN VALIDASI LAYANAN
    // ==========================================

    private function serviceRules(
        Request $request,
        ?Service $service = null
    ): array {

        $uniqueName = Rule::unique('services', 'name')
            ->where(function ($query) use ($request) {
                $query->where('type', $request->input('type'));
            });

        if ($service) {
            $uniqueName->ignore($service->id);
        }

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                $uniqueName,
            ],

            'type' => [
                'required',
                'in:regular,coin'
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99'
            ],
        ];
    }

    // ==========================================
    // VALIDASI NAMA LAYANAN COIN
    // ==========================================

    private function validateCoinServiceName(array $validated): void
    {
        $allowedCoinServices = [
            'Cuci Saja',
            'Kering Saja',
            'Cuci + Kering',
        ];

        if (
            $validated['type'] === 'coin' &&
            !in_array($validated['name'], $allowedCoinServices, true)
        ) {
            throw ValidationException::withMessages([
                'name' => 'Layanan Coin hanya boleh menggunakan nama Cuci Saja, Kering Saja, atau Cuci + Kering.'
            ]);
        }
    }

    // ==========================================
    // TAMBAH LAYANAN
    // ==========================================

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->serviceRules($request)
        );

        // Pastikan nama layanan Coin sesuai ketentuan.
        $this->validateCoinServiceName($validated);

        Service::create([
            'name' => $validated['name'],

            'type' => $validated['type'],

            'price' => $validated['price'],

            'is_active' => true,
        ]);

        return redirect()
            ->route('owner.services.index')
            ->with(
                'success',
                'Layanan berhasil ditambahkan.'
            );
    }

    // ==========================================
    // EDIT LAYANAN
    // ==========================================

    public function update(Request $request, Service $service)
    {
        $oldPrice = (float) $service->price;

        $validated = $request->validate(
            $this->serviceRules($request, $service)
        );

        // Validasi nama layanan Coin.
        $this->validateCoinServiceName($validated);

        // Jika sudah memiliki transaksi,
        // nama dan jenis layanan tidak boleh diubah.
        // Harga masih boleh diperbarui.
        if (
            $service->transactions()->exists() &&
            (
                $service->name !== $validated['name'] ||
                $service->type !== $validated['type']
            )
        ) {
            throw ValidationException::withMessages([
                'name' => 'Nama dan jenis layanan tidak dapat diubah karena layanan sudah digunakan dalam transaksi. Harga masih dapat diperbarui.'
            ]);
        }

        $service->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'price' => $validated['price'],
        ]);

        if ($oldPrice !== (float) $service->price) {
            app(ActivityLogService::class)->record(
                'service.price_updated',
                'Owner mengubah harga layanan ' . $service->name . '.',
                $service,
                ['old_price' => $oldPrice, 'new_price' => (float) $service->price]
            );
        }

        return redirect()
            ->route('owner.services.index')
            ->with(
                'success',
                'Data layanan berhasil diperbarui.'
            );
    }

    // ==========================================
    // STATUS LAYANAN
    // ==========================================

    public function status(Request $request, Service $service)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $service->update([
            'is_active' => $validated['is_active'],
        ]);

        return back()->with(
            'success',
            'Status layanan berhasil diperbarui.'
        );
    }

    // ==========================================
    // HAPUS LAYANAN
    // ==========================================

    public function destroy(Service $service)
    {
        // Jangan hapus layanan yang sudah memiliki transaksi.
        if ($service->transactions()->exists()) {
            return back()->with(
                'error',
                'Layanan tidak dapat dihapus karena sudah digunakan dalam transaksi. Nonaktifkan layanan sebagai gantinya.'
            );
        }

        $service->delete();

        return redirect()
            ->route('owner.services.index')
            ->with(
                'success',
                'Layanan berhasil dihapus.'
            );
    }
}
