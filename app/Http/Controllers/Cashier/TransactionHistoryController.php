<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionHistoryController extends Controller
{
    /** Menampilkan riwayat transaksi gabungan Reguler dan Self Service. */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'payment_status' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Transaction::query()->with([
            'user:id,name,username,phone',
            'service:id,name,type,price',
            'queues.machine:id,machine_code,type',
        ]);

        if (!empty($validated['search'])) {
            $term = $validated['search'];
            $query->where(function ($builder) use ($term) {
                $builder->where('transaction_code', 'like', "%{$term}%")
                    ->orWhereHas('user', function ($user) use ($term) {
                        $user->where('name', 'like', "%{$term}%")
                            ->orWhere('username', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%");
                    })
                    ->orWhereHas('service', function ($service) use ($term) {
                        $service->where('name', 'like', "%{$term}%");
                    });
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['payment_status'])) {
            $query->where('payment_status', $validated['payment_status']);
        }

        if (!empty($validated['date_from'])) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }

        if (!empty($validated['date_to'])) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        $transactions = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('pegawai.transactions.history', compact(
            'transactions',
            'validated'
        ));
    }
}
