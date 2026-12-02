@extends('pegawai.layout.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#183153]">Riwayat Transaksi</h1>
        <p class="mt-1 text-xs text-slate-500">Seluruh transaksi Reguler dan Self Service yang tercatat di Laundry Station.</p>
    </div>
    <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#315b99] hover:underline">Kembali ke Dashboard</a>
</div>

<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="GET" action="{{ route('cashier.transactions.history') }}" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-5">
        <input type="text" name="search" value="{{ $validated['search'] ?? '' }}" placeholder="Cari kode/nama pelanggan" class="rounded-lg border border-slate-200 px-3 py-2 text-xs md:col-span-2">
        <select name="status" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
            <option value="">Semua status</option>
            @foreach(['pending' => 'Menunggu', 'received' => 'Diterima', 'processing' => 'Diproses', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                <option value="{{ $value }}" @selected(($validated['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
            <option value="">Semua pembayaran</option>
            @foreach(['unpaid' => 'Belum dibayar', 'paid' => 'Lunas / Reward'] as $value => $label)
                <option value="{{ $value }}" @selected(($validated['payment_status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 md:col-span-5">
            <input type="date" name="date_from" value="{{ $validated['date_from'] ?? '' }}" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs">
            <input type="date" name="date_to" value="{{ $validated['date_to'] ?? '' }}" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs">
            <button class="rounded-lg bg-[#315b99] px-4 py-2 text-xs font-semibold text-white">Filter</button>
            <a href="{{ route('cashier.transactions.history') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-xs">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-3 py-3">Kode / Tanggal</th>
                    <th class="px-3 py-3">Pelanggan</th>
                    <th class="px-3 py-3">Layanan</th>
                    <th class="px-3 py-3">Total</th>
                    <th class="px-3 py-3">Pembayaran</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $transaction)
                <tr>
                    <td class="px-3 py-3">
                        <strong class="block text-[#315b99]">{{ $transaction->transaction_code }}</strong>
                        <span class="mt-1 block text-[10px] text-slate-400">{{ $transaction->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                    </td>
                    <td class="px-3 py-3">{{ $transaction->user?->name ?? '-' }}</td>
                    <td class="px-3 py-3">
                        <strong class="block">{{ $transaction->service?->name ?? '-' }}</strong>
                        <span class="text-[10px] text-slate-400">{{ $transaction->service?->type === 'coin' ? 'Self Service' : 'Reguler' }}</span>
                    </td>
                    <td class="px-3 py-3 font-semibold">Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}</td>
                    <td class="px-3 py-3">
                        @if($transaction->reward_redemption_id)
                            <span class="font-semibold text-emerald-700">Gratis · Reward</span>
                        @else
                            {{ $transaction->payment_status === 'paid' ? 'Lunas' : 'Belum dibayar' }}
                        @endif
                    </td>
                    <td class="px-3 py-3">{{ ucfirst($transaction->status) }}</td>
                    <td class="px-3 py-3">
                        <a href="{{ route('cashier.transactions.show', $transaction->id) }}" class="font-semibold text-[#315b99] hover:underline">Lihat</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-3 py-10 text-center text-slate-400">Belum ada transaksi yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
</div>
@endsection
