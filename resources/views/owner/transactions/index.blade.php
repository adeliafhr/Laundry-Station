@extends('owner.layout.app')

@section('title', 'Manajemen Transaksi')

@php
$formatStatus = function ($status) {
return match (strtolower((string) $status)) {
'pending' => 'Menunggu Verifikasi',
'verified' => 'Terverifikasi',
'accepted' => 'Diterima',
'received' => 'Diterima',
'processing' => 'Diproses',
'washing' => 'Sedang Dicuci',
'drying' => 'Sedang Dikeringkan',
'completed', 'complete' => 'Selesai',
'cancelled', 'canceled' => 'Dibatalkan',
'dibatalkan' => 'Dibatalkan',
default => ucfirst(str_replace('_', ' ', (string) $status)),
};
};

$formatPayment = function ($status) {
return match (strtolower((string) $status)) {
'paid' => 'Lunas',
'unpaid' => 'Belum Dibayar',
'partial' => 'Dibayar Sebagian',
'refunded' => 'Dikembalikan',
default => ucfirst(str_replace('_', ' ', (string) $status)),
};
};

$statusColor = function ($status) {
return match (strtolower((string) $status)) {
'completed', 'complete' => 'success',
'cancelled', 'canceled', 'dibatalkan' => 'danger',
'pending' => 'warning',
default => 'info',
};
};
@endphp

@push('styles')
<style>
    .transaction-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }

    .transaction-header h1 {
        margin: 0;
        font-size: 23px;
        font-weight: 700;
        color: #1d3557;
    }

    .transaction-header p {
        margin: 5px 0 0;
        color: #8998ad;
        font-size: 11px;
    }

    .transaction-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 13px;
        margin-bottom: 18px;
    }

    .transaction-stat {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        padding: 16px;
        background: white;
        border: 1px solid #e2e9f2;
        border-radius: 11px;
    }

    .transaction-stat-icon {
        display: flex;
        width: 42px;
        height: 42px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #edf4ff;
        color: #315b99;
        font-size: 16px;
    }

    .transaction-stat-icon.orange {
        background: #fff3df;
        color: #d58a20;
    }

    .transaction-stat-icon.green {
        background: #dcfce7;
        color: #168451;
    }

    .transaction-stat-icon.purple {
        background: #f0eaff;
        color: #7955b8;
    }

    .transaction-stat small {
        display: block;
        color: #8796aa;
        font-size: 10px;
    }

    .transaction-stat strong {
        display: block;
        margin-top: 4px;
        color: #1d3557;
        font-size: 20px;
        font-weight: 700;
    }

    .transaction-stat .stat-revenue {
        font-size: 15px;
    }

    .transaction-filter {
        padding: 16px;
        margin-bottom: 16px;
    }

    .transaction-filter-form {
        display: grid;
        grid-template-columns: minmax(200px, 1fr) 155px 155px 145px 145px auto;
        align-items: end;
        gap: 10px;
    }

    .transaction-field label {
        display: block;
        margin-bottom: 6px;
        color: #64748b;
        font-size: 10px;
        font-weight: 600;
    }

    .transaction-input {
        display: block;
        width: 100%;
        height: 39px;
        padding: 0 10px;
        border: 1px solid #dce4ee;
        border-radius: 7px;
        outline: none;
        background: white;
        color: #334155;
        font-size: 11px;
    }

    .transaction-input:focus {
        border-color: #315b99;
        box-shadow: 0 0 0 2px rgba(49, 91, 153, .08);
    }

    .transaction-filter-actions {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .transaction-filter-button {
        height: 39px;
        padding: 0 13px;
        border: 0;
        border-radius: 7px;
        background: #315b99;
        color: white;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }

    .transaction-reset {
        display: inline-flex;
        height: 39px;
        align-items: center;
        justify-content: center;
        padding: 0 11px;
        border: 1px solid #dce4ee;
        border-radius: 7px;
        color: #64748b;
        font-size: 11px;
    }

    .transaction-table-card {
        overflow: hidden;
        padding: 0;
    }

    .transaction-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 17px 18px;
        border-bottom: 1px solid #edf0f5;
    }

    .transaction-table-heading h2 {
        margin: 0;
        color: #1d3557;
        font-size: 14px;
        font-weight: 700;
    }

    .transaction-table-heading p {
        margin: 4px 0 0;
        color: #91a0b5;
        font-size: 10px;
    }

    .transaction-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .transaction-table {
        width: 100%;
        min-width: 950px;
        border-collapse: collapse;
    }

    .transaction-table th {
        padding: 12px 13px;
        background: #f8fafc;
        color: #718096;
        font-size: 10px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .transaction-table td {
        padding: 13px;
        border-top: 1px solid #edf0f5;
        color: #475569;
        font-size: 10px;
        vertical-align: middle;
    }

    .transaction-table tbody tr:hover {
        background: #fafcff;
    }

    .transaction-code {
        color: #315b99;
        font-weight: 700;
        white-space: nowrap;
    }

    .transaction-customer {
        color: #24364f;
        font-weight: 600;
    }

    .transaction-subtext {
        display: block;
        margin-top: 4px;
        color: #94a3b8;
        font-size: 9px;
    }

    .transaction-price {
        color: #1d3557;
        font-weight: 700;
        white-space: nowrap;
    }

    .transaction-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 9px;
        font-weight: 600;
        white-space: nowrap;
    }

    .transaction-badge.success {
        background: #dcfce7;
        color: #087c47;
    }

    .transaction-badge.warning {
        background: #fff3d6;
        color: #a66b0b;
    }

    .transaction-badge.danger {
        background: #fee2e2;
        color: #b42318;
    }

    .transaction-badge.info {
        background: #e8f1ff;
        color: #315b99;
    }

    .transaction-detail-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 10px;
        border: 1px solid #dce6f2;
        border-radius: 6px;
        background: white;
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }

    .transaction-detail-button:hover {
        background: #edf4ff;
    }

    .transaction-pagination {
        padding: 15px 18px;
        border-top: 1px solid #edf0f5;
    }

    .transaction-pagination nav {
        display: flex;
        justify-content: flex-end;
    }

    .transaction-pagination p {
        font-size: 10px;
    }

    /* MODAL DETAIL */

    .transaction-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 200;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 30, 50, .5);
    }

    .transaction-modal.show {
        display: flex;
    }

    .transaction-modal-content {
        width: 100%;
        max-width: 650px;
        max-height: 90vh;
        overflow-y: auto;
        border-radius: 13px;
        background: white;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .18);
    }

    .transaction-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 20px;
        border-bottom: 1px solid #edf0f5;
    }

    .transaction-modal-header h3 {
        margin: 0;
        color: #1d3557;
        font-size: 16px;
        font-weight: 700;
    }

    .transaction-modal-close {
        display: flex;
        width: 30px;
        height: 30px;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 7px;
        background: #f1f5f9;
        color: #64748b;
        cursor: pointer;
    }

    .transaction-modal-body {
        padding: 20px;
    }

    .detail-section {
        margin-bottom: 18px;
    }

    .detail-section h4 {
        margin: 0 0 10px;
        color: #315b99;
        font-size: 11px;
        font-weight: 700;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .detail-item {
        padding: 11px;
        border: 1px solid #edf0f5;
        border-radius: 8px;
        background: #fafcff;
        min-width: 0;
    }

    .detail-item small {
        display: block;
        margin-bottom: 5px;
        color: #94a3b8;
        font-size: 9px;
    }

    .detail-item strong {
        display: block;
        overflow-wrap: anywhere;
        color: #334155;
        font-size: 11px;
    }

    .detail-note {
        padding: 12px;
        border-radius: 8px;
        background: #f1f6ff;
        color: #526780;
        font-size: 11px;
        line-height: 1.6;
    }

    .detail-queue {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid #edf0f5;
        font-size: 10px;
    }

    .detail-queue:last-child {
        border-bottom: 0;
    }

    @media(max-width:1200px) {
        .transaction-filter-form {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media(max-width:850px) {
        .transaction-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width:600px) {
        .transaction-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .transaction-filter-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .transaction-field.search-field,
        .transaction-filter-actions {
            grid-column: 1/-1;
        }

        .transaction-filter-actions>* {
            flex: 1;
        }

        .transaction-stats {
            gap: 8px;
        }

        .transaction-stat {
            padding: 11px;
        }

        .transaction-stat-icon {
            width: 34px;
            height: 34px;
        }

        .transaction-stat strong {
            font-size: 16px;
        }

        .detail-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="transaction-header">
    <div>
        <h1>Manajemen Transaksi</h1>
        <p>Kelola dan pantau seluruh aktivitas transaksi Laundry Station.</p>
    </div>
    <span class="transaction-badge info">
        <i class="fa-solid fa-receipt mr-1"></i>
        OWNER PORTAL
    </span>
</div>

{{-- STATISTIK --}}

<section class="transaction-stats">

    <div class="transaction-stat">
        <div class="transaction-stat-icon">
            <i class="fa-solid fa-receipt"></i>
        </div>
        <div>
            <small>Total Transaksi</small>
            <strong>{{ number_format($totalTransactions) }}</strong>
        </div>
    </div>

    <div class="transaction-stat">
        <div class="transaction-stat-icon purple">
            <i class="fa-solid fa-calendar-day"></i>
        </div>
        <div>
            <small>Transaksi Hari Ini</small>
            <strong>{{ number_format($todayTransactions) }}</strong>
        </div>
    </div>

    <div class="transaction-stat">
        <div class="transaction-stat-icon orange">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div>
            <small>Menunggu Verifikasi</small>
            <strong>{{ number_format($pendingTransactions) }}</strong>
        </div>
    </div>

    <div class="transaction-stat">
        <div class="transaction-stat-icon green">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
            <small>Total Pembayaran Lunas</small>
            <strong class="stat-revenue">
                Rp{{ number_format((float)$totalRevenue, 0, ',', '.') }}
            </strong>
        </div>
    </div>

</section>

{{-- FILTER --}}

<section class="owner-card transaction-filter">

    <form action="{{ route('owner.transactions.index') }}"
        method="GET"
        class="transaction-filter-form">

        <div class="transaction-field search-field">
            <label for="search">Cari Transaksi</label>
            <input
                type="text"
                id="search"
                name="search"
                class="transaction-input"
                value="{{ request('search') }}"
                placeholder="Kode transaksi / nama pelanggan...">
        </div>

        <div class="transaction-field">
            <label for="status">Status Transaksi</label>
            <select name="status" id="status" class="transaction-input">
                <option value="">Semua Status</option>
                @foreach($statusOptions as $status)
                <option value="{{ $status }}"
                    {{ request('status') === $status ? 'selected' : '' }}>
                    {{ $formatStatus($status) }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="transaction-field">
            <label for="payment_status">Pembayaran</label>
            <select name="payment_status"
                id="payment_status"
                class="transaction-input">
                <option value="">Semua Pembayaran</option>
                @foreach($paymentOptions as $payment)
                <option value="{{ $payment }}"
                    {{ request('payment_status') === $payment ? 'selected' : '' }}>
                    {{ $formatPayment($payment) }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="transaction-field">
            <label for="date_from">Dari Tanggal</label>
            <input
                type="date"
                name="date_from"
                id="date_from"
                class="transaction-input"
                value="{{ request('date_from') }}">
        </div>

        <div class="transaction-field">
            <label for="date_to">Sampai Tanggal</label>
            <input
                type="date"
                name="date_to"
                id="date_to"
                class="transaction-input"
                value="{{ request('date_to') }}">
        </div>

        <div class="transaction-filter-actions">
            <button type="submit" class="transaction-filter-button">
                <i class="fa-solid fa-filter mr-1"></i>
                Filter
            </button>

            <a href="{{ route('owner.transactions.index') }}"
                class="transaction-reset">
                Reset
            </a>
        </div>

    </form>
</section>

{{-- TABEL TRANSAKSI --}}

<section class="owner-card transaction-table-card">

    <div class="transaction-table-heading">
        <div>
            <h2>Daftar Transaksi</h2>
            <p>Seluruh transaksi yang tercatat di sistem.</p>
        </div>

        <span class="transaction-badge info">
            {{ $transactions->total() }} Data
        </span>
    </div>

    <div class="transaction-table-wrap">

        <table class="transaction-table">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Layanan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status Transaksi</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse($transactions as $transaction)

                @php
                $transactionStatus = strtolower((string) $transaction->status);
                $paymentStatus = strtolower((string) $transaction->payment_status);

                $transactionColor = $statusColor($transactionStatus);

                $paymentColor = $paymentStatus === 'paid'
                ? 'success'
                : ($paymentStatus === 'refunded' ? 'danger' : 'warning');

                $typeLabel = $transaction->service?->type === 'coin'
                ? 'Self Service'
                : 'Reguler';

                $weight = $transaction->actual_weight
                ?? $transaction->weight_input;
                @endphp

                <tr>
                    <td>
                        {{ $transactions->firstItem() + $loop->index }}
                    </td>

                    <td>
                        <span class="transaction-code">
                            {{ $transaction->transaction_code }}
                        </span>
                    </td>

                    <td>
                        <span class="transaction-customer">
                            {{ $transaction->user?->name ?? 'Pelanggan tidak tersedia' }}
                        </span>
                        <span class="transaction-subtext">
                            {{ $transaction->user?->username ?? '-' }}
                        </span>
                    </td>

                    <td>
                        <strong>{{ $transaction->service?->name ?? '-' }}</strong>
                        <span class="transaction-subtext">{{ $typeLabel }}</span>
                    </td>

                    <td>
                        {{ $transaction->created_at?->format('d/m/Y') }}
                        <span class="transaction-subtext">
                            {{ $transaction->created_at?->format('H:i') }}
                        </span>
                    </td>

                    <td>
                        <span class="transaction-price">
                            Rp{{ number_format((float)$transaction->total_amount, 0, ',', '.') }}
                        </span>
                    </td>

                    <td>
                        <span class="transaction-badge {{ $transactionColor }}">
                            {{ $formatStatus($transaction->status) }}
                        </span>
                    </td>

                    <td>
                        <span class="transaction-badge {{ $paymentColor }}">
                            {{ $formatPayment($transaction->payment_status) }}
                        </span>
                    </td>

                    <td>
                        <button
                            type="button"
                            class="transaction-detail-button"
                            data-modal-open="transaction-modal-{{ $transaction->id }}">
                            <i class="fa-solid fa-eye"></i>
                            Detail
                        </button>
                    </td>
                </tr>

                @empty

                <tr>
                    <td colspan="9" class="py-12 text-center">
                        <div class="flex flex-col items-center gap-2 text-slate-400">
                            <i class="fa-solid fa-receipt text-3xl"></i>
                            <strong class="text-xs">Transaksi Tidak Ditemukan</strong>
                            <span class="text-[10px]">
                                Belum ada transaksi yang sesuai dengan pencarian atau filter.
                            </span>
                        </div>
                    </td>
                </tr>

                @endforelse

            </tbody>

        </table>
    </div>

    <div class="transaction-pagination">
        {{ $transactions->links() }}
    </div>

</section>

{{-- MODAL DETAIL SETIAP TRANSAKSI --}}

@foreach($transactions as $transaction)

@php
$weight = $transaction->actual_weight ?? $transaction->weight_input;
@endphp

<div
    class="transaction-modal"
    id="transaction-modal-{{ $transaction->id }}"
    aria-hidden="true">

    <div class="transaction-modal-content">

        <div class="transaction-modal-header">
            <div>
                <h3>Detail Transaksi</h3>
                <span class="transaction-subtext">
                    {{ $transaction->transaction_code }}
                </span>
            </div>

            <button
                type="button"
                class="transaction-modal-close"
                data-modal-close
                aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="transaction-modal-body">

            {{-- INFORMASI PELANGGAN --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-user mr-1"></i>
                    Informasi Pelanggan
                </h4>

                <div class="detail-grid">

                    <div class="detail-item">
                        <small>Nama Pelanggan</small>
                        <strong>{{ $transaction->user?->name ?? '-' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Username</small>
                        <strong>{{ $transaction->user?->username ?? '-' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Nomor Telepon</small>
                        <strong>{{ $transaction->user?->phone ?? '-' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Tanggal Transaksi</small>
                        <strong>{{ $transaction->created_at?->format('d M Y, H:i') }}</strong>
                    </div>

                </div>
            </div>

            {{-- INFORMASI LAYANAN --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-shirt mr-1"></i>
                    Informasi Layanan
                </h4>

                <div class="detail-grid">

                    <div class="detail-item">
                        <small>Jenis Layanan</small>
                        <strong>
                            {{ $transaction->service?->type === 'coin' ? 'Self Service' : 'Reguler' }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Nama Layanan</small>
                        <strong>{{ $transaction->service?->name ?? '-' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Berat Input</small>
                        <strong>
                            {{ $transaction->weight_input !== null
                                    ? number_format((float)$transaction->weight_input, 2, ',', '.') . ' kg'
                                    : '-' }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Berat Aktual</small>
                        <strong>
                            {{ $transaction->actual_weight !== null
                                    ? number_format((float)$transaction->actual_weight, 2, ',', '.') . ' kg'
                                    : 'Belum divalidasi' }}
                        </strong>
                    </div>

                </div>
            </div>

            {{-- INFORMASI PEMBAYARAN --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-wallet mr-1"></i>
                    Informasi Pembayaran
                </h4>

                <div class="detail-grid">

                    <div class="detail-item">
                        <small>Subtotal</small>
                        <strong>
                            Rp{{ number_format((float)$transaction->subtotal, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Diskon</small>
                        <strong>
                            Rp{{ number_format((float)$transaction->discount_amount, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Total Pembayaran</small>
                        <strong style="color:#315b99">
                            Rp{{ number_format((float)$transaction->total_amount, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Metode Pembayaran</small>
                        <strong>
                            {{ $transaction->payment_method
                                    ? strtoupper($transaction->payment_method)
                                    : '-' }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Status Pembayaran</small>
                        <strong>{{ $formatPayment($transaction->payment_status) }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Waktu Pembayaran</small>
                        <strong>
                            {{ $transaction->paid_at?->format('d M Y, H:i') ?? 'Belum dibayar' }}
                        </strong>
                    </div>

                </div>
            </div>

            {{-- STATUS DAN PETUGAS --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-clipboard-check mr-1"></i>
                    Status dan Petugas
                </h4>

                <div class="detail-grid">

                    <div class="detail-item">
                        <small>Status Transaksi</small>
                        <strong>{{ $formatStatus($transaction->status) }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Dibuat Oleh</small>
                        <strong>{{ $transaction->creator?->name ?? 'Pelanggan' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Diverifikasi Oleh</small>
                        <strong>{{ $transaction->verifier?->name ?? 'Belum diverifikasi' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Pembayaran Diterima Oleh</small>
                        <strong>{{ $transaction->receiver?->name ?? 'Belum diterima' }}</strong>
                    </div>

                    <div class="detail-item">
                        <small>Waktu Verifikasi</small>
                        <strong>
                            {{ $transaction->verified_at?->format('d M Y, H:i') ?? '-' }}
                        </strong>
                    </div>

                    <div class="detail-item">
                        <small>Waktu Selesai</small>
                        <strong>
                            {{ $transaction->completed_at?->format('d M Y, H:i') ?? 'Belum selesai' }}
                        </strong>
                    </div>

                </div>
            </div>

            {{-- ANTREAN --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-list-ol mr-1"></i>
                    Informasi Antrean
                </h4>

                @forelse($transaction->queues as $queue)
                <div class="detail-queue">
                    <div>
                        <strong>
                            {{ ucfirst($queue->stage) }}
                            · Antrean #{{ $queue->queue_number }}
                        </strong>
                        <span class="transaction-subtext">
                            {{ $queue->machine?->machine_code ?? 'Mesin belum dialokasikan' }}
                        </span>
                    </div>

                    <span class="transaction-badge info">
                        {{ ucfirst(str_replace('_', ' ', $queue->status)) }}
                    </span>
                </div>
                @empty
                <div class="detail-note">
                    Transaksi ini belum memiliki antrean.
                </div>
                @endforelse
            </div>

            {{-- CATATAN --}}

            <div class="detail-section">
                <h4>
                    <i class="fa-solid fa-note-sticky mr-1"></i>
                    Catatan
                </h4>

                <div class="detail-note">
                    {{ $transaction->notes ?: 'Tidak ada catatan untuk transaksi ini.' }}
                </div>
            </div>

        </div>

    </div>
</div>

@endforeach

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {

        // BUKA MODAL
        document.querySelectorAll('[data-modal-open]').forEach(button => {
            button.addEventListener('click', function() {
                const modalId = this.dataset.modalOpen;
                const modal = document.getElementById(modalId);

                if (modal) {
                    modal.classList.add('show');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                }
            });
        });

        // TUTUP MODAL
        function closeModal(modal) {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');

            if (!document.querySelector('.transaction-modal.show')) {
                document.body.style.overflow = '';
            }
        }

        document.querySelectorAll('.transaction-modal').forEach(modal => {

            modal.querySelectorAll('[data-modal-close]').forEach(button => {
                button.addEventListener('click', () => closeModal(modal));
            });

            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    closeModal(modal);
                }
            });

        });

        // TUTUP DENGAN ESCAPE
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.transaction-modal.show')
                    .forEach(modal => closeModal(modal));
            }
        });

    });
</script>
@endpush