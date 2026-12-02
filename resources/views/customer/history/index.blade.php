
@extends('customer.layout.app')

@section('title', 'Riwayat Pesanan')

@section('content')

<div class="mb-4">
    <p class="text-[10px] text-slate-400">
        Customer Portal / Riwayat
    </p>

    <h1 class="text-2xl font-bold text-[#1d3557]">
        {{ $stampOnly ? 'Riwayat Transaksi Penerima Stamp' : 'Riwayat Pesanan' }}
    </h1>

    <p class="mt-1 text-xs text-slate-500">
        @if($stampOnly)
            Menampilkan transaksi yang berhasil mendapatkan stamp reward.
        @else
            Semua transaksi yang pernah Anda buat di Laundry Station.
        @endif
    </p>
</div>

{{-- FILTER --}}
<section class="ls-card mb-4 p-4">

    <form method="GET"
          action="{{ route('customer.history.index') }}"
          class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-5">

        @if($stampOnly)
            <input type="hidden" name="stamp_only" value="1">
        @endif

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Cari Transaksi
            </label>

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Kode transaksi / layanan..."
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Status Transaksi
            </label>

            <select
                name="status"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
            >
                <option value="">Semua Status</option>

                @foreach($statusOptions as $option)
                    <option
                        value="{{ $option }}"
                        @selected(request('status') === $option)
                    >
                        {{ ucfirst(str_replace('_', ' ', $option)) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Pembayaran
            </label>

            <select
                name="payment_status"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
            >
                <option value="">Semua Pembayaran</option>

                @foreach($paymentOptions as $option)
                    <option
                        value="{{ $option }}"
                        @selected(request('payment_status') === $option)
                    >
                        {{ ucfirst($option) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Dari Tanggal
            </label>

            <input
                type="date"
                name="date_from"
                value="{{ request('date_from') }}"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Sampai Tanggal
            </label>

            <input
                type="date"
                name="date_to"
                value="{{ request('date_to') }}"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
            >
        </div>

        <div class="flex flex-wrap items-end gap-2 md:col-span-2 lg:col-span-5">

            <button
                type="submit"
                class="rounded-lg bg-[#315b99] px-5 py-2.5 text-xs font-semibold text-white"
            >
                <i class="fa-solid fa-filter mr-1"></i>
                Filter
            </button>

            <a
                href="{{ route('customer.history.index', $stampOnly ? ['stamp_only' => 1] : []) }}"
                class="rounded-lg border border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-600"
            >
                Reset Filter
            </a>

            @if($stampOnly)
                <a
                    href="{{ route('customer.history.index') }}"
                    class="rounded-lg border border-[#315b99] px-5 py-2.5 text-xs font-semibold text-[#315b99]"
                >
                    <i class="fa-solid fa-list mr-1"></i>
                    Tampilkan Semua Riwayat
                </a>
            @endif

        </div>
    </form>
</section>

{{-- TABEL RIWAYAT --}}
<section class="ls-card overflow-hidden">

    @if($transactions->isNotEmpty())

        <div class="overflow-x-auto">

            <table class="w-full min-w-[750px] text-left text-xs">

                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Kode Transaksi</th>
                        <th class="px-5 py-3 font-semibold">Layanan</th>
                        <th class="px-5 py-3 font-semibold">Jenis</th>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 text-right font-semibold">Total</th>
                        <th class="px-5 py-3 font-semibold">Status</th>

                        @if($stampOnly)
                            <th class="px-5 py-3 font-semibold">Stamp</th>
                        @endif
                    </tr>
                </thead>

                <tbody>

                    @foreach($transactions as $transaction)

                        @php
                            // Status memakai pemetaan antrean/transaksi yang sama
                            // dengan dashboard pelanggan.
                            $label = $transaction->dashboard_status ?? 'Menunggu Verifikasi';

                            $type = $transaction->service?->type === 'coin'
                                ? 'Self Service'
                                : 'Reguler';
                        @endphp

                        <tr class="border-t border-slate-100">

                            <td class="px-5 py-4 font-semibold text-[#315b99]">
                                {{ $transaction->transaction_code }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $transaction->service?->name ?? 'Layanan Laundry' }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $type }}
                            </td>

                            <td class="px-5 py-4 text-slate-500">
                                {{ $transaction->created_at?->format('d M Y') }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold">
                                Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="ls-badge">
                                    {{ $label }}
                                </span>
                            </td>

                            @if($stampOnly)
                                <td class="px-5 py-4">
                                    <span class="font-semibold text-emerald-600">
                                        <i class="fa-solid fa-award mr-1"></i>
                                        +1 Stamp
                                    </span>
                                </td>
                            @endif

                        </tr>

                    @endforeach

                </tbody>
            </table>

        </div>

        <div class="border-t border-slate-100 p-4">
            {{ $transactions->links() }}
        </div>

    @else

        <div class="ls-empty">
            <i class="fa-solid fa-receipt"></i>

            <strong>
                {{ $stampOnly ? 'Belum Ada Transaksi Penerima Stamp' : 'Belum Ada Riwayat Pesanan' }}
            </strong>

            <span class="text-[10px]">
                {{ $stampOnly
                    ? 'Transaksi yang mendapatkan stamp akan muncul di sini.'
                    : 'Transaksi yang Anda buat akan muncul di sini.'
                }}
            </span>
        </div>

    @endif

</section>

@endsection
