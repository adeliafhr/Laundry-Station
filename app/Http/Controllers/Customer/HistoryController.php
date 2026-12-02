<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\StampHistory;
use App\Models\Transaction;
use App\Services\CustomerTransactionStatusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'payment_status' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date'],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
            'stamp_only' => ['nullable', 'boolean'],
        ]);

        $stampOnly = $request->boolean('stamp_only');

        $query = $user->transactions()
            ->with([
                'service',
                'queues' => function ($queueQuery) {
                    $queueQuery
                        ->select([
                            'id',
                            'transaction_id',
                            'machine_id',
                            'stage',
                            'status',
                            'started_at',
                            'completed_at',
                            'skipped_at',
                        ])
                        ->with('machine:id,type')
                        ->orderBy('id');
                },
            ]);

        // Hanya transaksi yang benar-benar mendapatkan stamp.
        if ($stampOnly) {
            $query->whereIn(
                'id',
                StampHistory::query()
                    ->where('user_id', $user->id)
                    ->whereNotNull('transaction_id')
                    ->select('transaction_id')
            );
        }

        // Pencarian kode transaksi dan nama layanan.
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where(
                    'transaction_code',
                    'like',
                    "%{$search}%"
                )->orWhereHas('service', function ($service) use ($search) {
                    $service->where(
                        'name',
                        'like',
                        "%{$search}%"
                    );
                });
            });
        }

        // Filter status transaksi.
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Filter pembayaran.
        if (!empty($validated['payment_status'])) {
            $query->where(
                'payment_status',
                $validated['payment_status']
            );
        }

        // Filter tanggal awal.
        if (!empty($validated['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated['date_from']
            );
        }

        // Filter tanggal akhir.
        if (!empty($validated['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated['date_to']
            );
        }

        $transactions = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Gunakan pemetaan status yang sama dengan dashboard pelanggan.
        $transactions->getCollection()->transform(
            fn (Transaction $transaction) => app(CustomerTransactionStatusService::class)
                ->decorate($transaction)
        );

        // Pilihan filter diambil dari transaksi pelanggan.
        $statusOptions = $user->transactions()
            ->whereNotNull('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        $paymentOptions = $user->transactions()
            ->whereNotNull('payment_status')
            ->distinct()
            ->orderBy('payment_status')
            ->pluck('payment_status');

        return view('customer.history.index', compact(
            'transactions',
            'statusOptions',
            'paymentOptions',
            'stampOnly'
        ));
    }
}
