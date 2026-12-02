<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * Menampilkan manajemen transaksi Owner.
     */
    public function index(Request $request)
    {
        // ==========================================
        // VALIDASI FILTER
        // ==========================================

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

        // ==========================================
        // QUERY DASAR TRANSAKSI
        // ==========================================

        $query = Transaction::with([
            'user:id,name,username,phone',
            'service:id,name,type,price',
            'creator:id,name',
            'verifier:id,name',
            'receiver:id,name',
            'queues.machine:id,machine_code,type',
        ]);

        // ==========================================
        // PENCARIAN
        // ==========================================

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")

                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })

                    ->orWhereHas('service', function ($serviceQuery) use ($search) {
                        $serviceQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // ==========================================
        // FILTER STATUS TRANSAKSI
        // ==========================================

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // ==========================================
        // FILTER STATUS PEMBAYARAN
        // ==========================================

        if (!empty($validated['payment_status'])) {
            $query->where(
                'payment_status',
                $validated['payment_status']
            );
        }

        // ==========================================
        // FILTER TANGGAL
        // ==========================================

        if (!empty($validated['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated['date_from']
            );
        }

        if (!empty($validated['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated['date_to']
            );
        }

        // ==========================================
        // DAFTAR TRANSAKSI
        // ==========================================

        $transactions = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // ==========================================
        // STATISTIK TRANSAKSI
        // Tidak mengikuti filter tabel
        // ==========================================

        $totalTransactions = Transaction::count();

        $todayTransactions = Transaction::whereDate(
            'created_at',
            today()
        )->count();

        $pendingTransactions = Transaction::where(
            'status',
            'pending'
        )->count();

        $paidTransactions = Transaction::where(
            'payment_status',
            'paid'
        )->count();

        $totalRevenue = Transaction::where(
            'payment_status',
            'paid'
        )->sum('total_amount');

        // ==========================================
        // DATA FILTER UNTUK VIEW
        // ==========================================

        $statusOptions = Transaction::query()
            ->whereNotNull('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        $paymentOptions = Transaction::query()
            ->whereNotNull('payment_status')
            ->distinct()
            ->orderBy('payment_status')
            ->pluck('payment_status');

        return view('owner.transactions.index', compact(
            'transactions',
            'totalTransactions',
            'todayTransactions',
            'pendingTransactions',
            'paidTransactions',
            'totalRevenue',
            'statusOptions',
            'paymentOptions'
        ));
    }
}
