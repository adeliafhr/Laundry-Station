@extends('pegawai.layout.app')

@section('title', 'Transaksi Self Service / Coin')

@section('content')

@php
$statusLabels = [
'pending' => 'Menunggu Antrean',
'processing' => 'Sedang Diproses',
'completed' => 'Selesai',
'cancelled' => 'Dibatalkan',
];

// Tidak menggunakan status confirmed.
$queueStatusLabels = [
'waiting' => 'Menunggu Giliran',
'called' => 'Dipanggil - Menunggu Konfirmasi',
'in_progress' => 'Sedang Digunakan',
'completed' => 'Tahap Selesai',
'skipped' => 'Dilewati',
];

$stageLabels = [
'washer' => 'Mesin Cuci',
'dryer' => 'Pengering',
];

$paymentLabels = [
'unpaid' => 'Belum Lunas',
'paid' => 'Lunas',
];
@endphp

<div class="transaction-page">

    {{-- HEADER --}}
    <div class="page-heading">
        <div>
            <h1>Transaksi Self Service / Coin</h1>
            <p>
                Pantau transaksi self service, antrean mesin,
                dan verifikasi pembayaran pelanggan.
            </p>
        </div>

        <span class="page-category">
            <i class="fa-solid fa-coins"></i>
            Self Service / Coin
        </span>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('success'))
    <div class="alert-success">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        {{ $errors->first() }}
    </div>
    @endif

    {{-- STATISTIK --}}
    <div class="stat-grid">

        <div class="stat-card">
            <div>
                <span>Total Transaksi Coin</span>
                <h2>{{ number_format($totalTransactions) }}</h2>
                <small>Seluruh pesanan self service</small>
            </div>

            <div class="stat-icon blue">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <span>Transaksi Hari Ini</span>
                <h2>{{ number_format($todayTransactions) }}</h2>
                <small>Pesanan masuk hari ini</small>
            </div>

            <div class="stat-icon purple">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <span>Transaksi Belum Lunas</span>
                <h2>{{ number_format($unpaidTransactions) }}</h2>
                <small>Menunggu verifikasi pembayaran</small>
            </div>

            <div class="stat-icon orange">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

    </div>

    {{-- DAFTAR TRANSAKSI --}}
    <div class="transaction-card">

        <div class="card-heading">
            <div>
                <h3>Daftar Transaksi Self Service</h3>
                <p>
                    Pantau pesanan, antrean, dan pembayaran pelanggan.
                </p>
            </div>

            <span class="total-badge">
                {{ $transactions->total() }} Transaksi
            </span>
        </div>

        {{-- FILTER --}}
        <form method="GET"
            action="{{ request()->url() }}"
            class="filter-form">

            <div class="search-field">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode, nama pelanggan, nomor HP...">
            </div>

            <select name="status">
                <option value="">Semua Status Transaksi</option>

                @foreach($statusOptions as $status)
                <option value="{{ $status }}"
                    @selected(request('status')==$status)>
                    {{ $statusLabels[$status] ?? ucfirst($status) }}
                </option>
                @endforeach
            </select>

            <select name="payment_status">
                <option value="">Semua Pembayaran</option>

                @foreach($paymentOptions as $payment)
                <option value="{{ $payment }}"
                    @selected(request('payment_status')==$payment)>
                    {{ $paymentLabels[$payment] ?? ucfirst($payment) }}
                </option>
                @endforeach
            </select>

            <input
                type="date"
                name="date_from"
                value="{{ request('date_from') }}">

            <input
                type="date"
                name="date_to"
                value="{{ request('date_to') }}">

            <button type="submit" class="filter-button">
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <a href="{{ request()->url() }}" class="reset-button">
                Reset
            </a>

        </form>

        {{-- TABEL --}}
        <div class="table-wrapper">

            <table class="coin-table">

                <thead>
                    <tr>
                        <th>KODE TRANSAKSI</th>
                        <th>PELANGGAN</th>
                        <th>LAYANAN</th>
                        <th>TANGGAL</th>
                        <th>BERAT</th>
                        <th>ANTREAN</th>
                        <th>TOTAL</th>
                        <th>PEMBAYARAN</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($transactions as $transaction)

                    @php
                    // Antrean yang sedang dipanggil
                    // dan membutuhkan konfirmasi pegawai.
                    $calledQueue = $transaction->queues->first(
                    function ($queue) {
                    return $queue->status === 'called'
                    && $queue->confirmation_required;
                    }
                    );

                    // Kelas status transaksi.
                    $transactionStatusClass = match ($transaction->status) {
                    'processing' => 'status-processing',
                    'completed' => 'status-completed',
                    'cancelled' => 'status-cancelled',
                    default => '',
                    };
                    @endphp

                    <tr>

                        {{-- KODE TRANSAKSI --}}
                        <td>
                            <strong class="transaction-code">
                                {{ $transaction->transaction_code }}
                            </strong>
                        </td>

                        {{-- PELANGGAN --}}
                        <td>
                            <strong>
                                {{ $transaction->user?->name ?? '-' }}
                            </strong>

                            <small>
                                {{ $transaction->user?->phone ?? '-' }}
                            </small>
                        </td>

                        {{-- LAYANAN --}}
                        <td>
                            <strong>
                                {{ $transaction->service?->name ?? '-' }}
                            </strong>

                            <small>Self Service</small>
                        </td>

                        {{-- TANGGAL --}}
                        <td>
                            {{ $transaction->created_at->format('d/m/Y') }}

                            <small>
                                {{ $transaction->created_at->format('H:i') }}
                            </small>
                        </td>

                        {{-- BERAT --}}
                        <td>
                            @if(!is_null($transaction->actual_weight))

                            <strong>
                                {{ number_format(
                                            (float) $transaction->actual_weight,
                                            2,
                                            ',',
                                            '.'
                                        ) }} kg
                            </strong>

                            <small class="weight-verified">
                                Berat aktual terverifikasi
                            </small>

                            @else

                            <strong>
                                {{ number_format(
                                            (float) $transaction->weight_input,
                                            2,
                                            ',',
                                            '.'
                                        ) }} kg
                            </strong>

                            <small>
                                Berat input pelanggan
                            </small>

                            @endif
                        </td>

                        {{-- ANTREAN --}}
                        <td>

                            @forelse($transaction->queues as $queue)

                            @php
                            $queueBadgeClass = match ($queue->status) {
                            'waiting' => 'queue-waiting',
                            'called' => 'queue-called',
                            'in_progress' => 'queue-in-progress',
                            'completed' => 'queue-completed',
                            'skipped' => 'queue-skipped',
                            default => '',
                            };
                            @endphp

                            <div class="queue-item">

                                <strong>
                                    #{{ $queue->queue_number }}
                                </strong>

                                <small>
                                    {{ $stageLabels[$queue->stage] ?? ucfirst($queue->stage) }}
                                </small>

                                <span class="queue-badge {{ $queueBadgeClass }}">
                                    {{ $queueStatusLabels[$queue->status] ?? ucfirst($queue->status) }}
                                </span>

                                @if($queue->machine)
                                <small>
                                    {{ $queue->machine->machine_code }}
                                </small>
                                @endif

                            </div>

                            @empty

                            <span class="no-queue">
                                Belum ada antrean
                            </span>

                            @endforelse

                        </td>

                        {{-- TOTAL --}}
                        <td>
                            <strong>
                                Rp{{ number_format(
                                        (float) $transaction->total_amount,
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                            </strong>
                        </td>

                        {{-- PEMBAYARAN --}}
                        <td>
                            <span class="payment-badge
                                    {{ $transaction->payment_status === 'paid' ? 'paid' : 'unpaid' }}">

                                {{ $transaction->reward_redemption_id ? 'Gratis (Reward Stamp)' : ($paymentLabels[$transaction->payment_status] ?? ucfirst($transaction->payment_status)) }}

                            </span>
                        </td>

                        {{-- STATUS TRANSAKSI --}}
                        <td>
                            <span class="transaction-status {{ $transactionStatusClass }}">

                                {{ $statusLabels[$transaction->status] ?? ucfirst($transaction->status) }}

                            </span>
                        </td>

                        {{-- AKSI --}}
                        <td>

                            <div class="action-buttons">

                                {{-- DETAIL --}}
                                <a href="{{ url('/cashier/transaksi/' . $transaction->id) }}"
                                    class="detail-button">

                                    Detail
                                    <i class="fa-solid fa-chevron-right"></i>

                                </a>

                                {{-- VERIFIKASI PEMBAYARAN DAN BERAT AKTUAL --}}
                                @if(
                                (
                                $transaction->payment_status === 'unpaid' ||
                                ($transaction->payment_status === 'paid' && $transaction->reward_redemption_id)
                                ) &&
                                $transaction->status === 'pending' &&
                                $calledQueue
                                )

                                <form
                                    action="{{ route(
                                                'cashier.transactions.confirm-coin',
                                                $transaction->id
                                            ) }}"
                                    method="POST"
                                    class="verify-form"
                                    onsubmit="return confirm('{{ $transaction->reward_redemption_id ? 'Pastikan reward gratis dan berat aktual sudah benar. Lanjutkan verifikasi?' : 'Pastikan berat aktual dan pembayaran sudah benar. Lanjutkan konfirmasi transaksi?' }}')">

                                    @csrf

                                    {{-- INPUT BERAT AKTUAL --}}
                                    @if(is_null($transaction->actual_weight))

                                    <div class="actual-weight-field">

                                        <label for="actual_weight_{{ $transaction->id }}">
                                            Berat Aktual Cucian (kg)
                                        </label>

                                        <input
                                            type="number"
                                            id="actual_weight_{{ $transaction->id }}"
                                            name="actual_weight"
                                            step="0.01"
                                            min="0.1"
                                            max="8"
                                            value="{{ old('actual_weight', $transaction->weight_input) }}"
                                            required
                                            class="ls-input"
                                            placeholder="Masukkan berat aktual">

                                        <small>
                                            Maksimal berat cucian 8 kg.
                                        </small>

                                    </div>

                                    @endif

                                    <button type="submit" class="verify-button">

                                        <i class="fa-solid fa-check-circle"></i>

                                        {{ $transaction->reward_redemption_id ? 'Verifikasi Reward & Mulai Proses' : 'Verifikasi & Mulai Proses' }}

                                    </button>

                                </form>

                                @elseif($transaction->payment_status === 'paid' && !$transaction->reward_redemption_id)

                                <span class="verified-badge">
                                    <i class="fa-solid fa-check-circle"></i>
                                    Pembayaran Terverifikasi
                                </span>

                                @elseif($transaction->status === 'pending')

                                <span class="waiting-action">
                                    <i class="fa-solid fa-clock"></i>
                                    Menunggu antrean dipanggil
                                </span>

                                @endif

                            </div>

                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="10">

                            <div class="empty-state">

                                <i class="fa-solid fa-coins"></i>

                                <h4>Belum Ada Transaksi Self Service</h4>

                                <p>
                                    Pesanan Self Service / Coin
                                    pelanggan akan muncul di sini.
                                </p>

                            </div>

                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="pagination-wrapper">

            <span>
                Menampilkan {{ $transactions->firstItem() ?? 0 }}
                - {{ $transactions->lastItem() ?? 0 }}
                dari {{ $transactions->total() }} transaksi
            </span>

            {{ $transactions->links() }}

        </div>

    </div>

</div>

@endsection


{{-- =====================================================
    CSS
===================================================== --}}

@push('styles')

<style>
    .transaction-page {
        width: 100%;
        min-width: 0;
    }

    /* HEADER */

    .page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 25px;
    }

    .page-heading h1 {
        font-size: 25px;
        color: #183153;
        margin: 0;
        font-weight: 800;
    }

    .page-heading p {
        font-size: 13px;
        color: #8498b3;
        margin-top: 7px;
    }

    .page-category {
        padding: 11px 15px;
        border-radius: 9px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* STATISTIK */

    .stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 23px;
    }

    .stat-card {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        background: white;
        padding: 20px;
        border: 1px solid #e0e8f2;
        border-radius: 13px;
        min-width: 0;
    }

    .stat-card span {
        color: #8498b3;
        font-size: 11px;
    }

    .stat-card h2 {
        font-size: 27px;
        color: #183153;
        margin: 12px 0 5px;
    }

    .stat-card small {
        color: #91a2b8;
        font-size: 10px;
    }

    .stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .stat-icon.blue {
        background: #eaf1ff;
        color: #315b99;
    }

    .stat-icon.purple {
        background: #f0ebff;
        color: #8460ce;
    }

    .stat-icon.orange {
        background: #fff0e2;
        color: #e58a32;
    }

    /* CARD TRANSAKSI */

    .transaction-card {
        background: white;
        border: 1px solid #e0e8f2;
        border-radius: 13px;
        padding: 22px;
        min-width: 0;
    }

    .card-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .card-heading h3 {
        color: #183153;
        font-size: 15px;
        margin: 0;
    }

    .card-heading p {
        font-size: 11px;
        color: #8a9db5;
        margin-top: 6px;
    }

    .total-badge {
        background: #eaf1fc;
        color: #315b99;
        border-radius: 20px;
        padding: 8px 12px;
        font-size: 10px;
        font-weight: 700;
    }

    /* FILTER */

    .filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        margin-bottom: 20px;
    }

    .search-field {
        flex: 1 1 230px;
        position: relative;
    }

    .search-field i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a5ba;
        pointer-events: none;
    }

    .search-field input {
        width: 100%;
        padding: 10px 12px 10px 35px;
    }

    .filter-form input,
    .filter-form select {
        border: 1px solid #dce5f0;
        border-radius: 8px;
        padding: 10px;
        background: white;
        color: #536b89;
        font-size: 10px;
        min-width: 120px;
        outline: none;
    }

    .filter-form .search-field input {
        width: 100%;
        padding: 10px 12px 10px 34px;
    }

    .filter-button {
        background: #315b99;
        color: white;
        border: none;
        border-radius: 8px;
        padding: 10px 14px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
    }

    .filter-button:hover {
        background: #244878;
    }

    .reset-button {
        background: #f0f3f8;
        color: #536b89;
        padding: 10px 13px;
        border-radius: 8px;
        font-size: 11px;
        display: flex;
        align-items: center;
    }

    /* TABEL */

    .table-wrapper {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }

    .coin-table {
        width: 100%;
        min-width: 1150px;
        border-collapse: collapse;
    }

    .coin-table thead {
        background: #f0f4fa;
    }

    .coin-table th {
        padding: 14px 12px;
        text-align: left;
        font-size: 9px;
        color: #6d829e;
        white-space: nowrap;
    }

    .coin-table td {
        padding: 14px 12px;
        border-bottom: 1px solid #edf1f6;
        font-size: 11px;
        color: #536b89;
        vertical-align: middle;
    }

    .coin-table td small {
        display: block;
        font-size: 10px;
        color: #94a5ba;
        margin-top: 5px;
    }

    .transaction-code {
        color: #315b99;
        white-space: nowrap;
    }

    /* BERAT AKTUAL */

    .weight-verified {
        color: #16834b !important;
        font-weight: 600;
    }

    .actual-weight-field {
        width: 180px;
        margin-bottom: 8px;
    }

    .actual-weight-field label {
        display: block;
        font-size: 10px;
        font-weight: 700;
        color: #315b99;
        margin-bottom: 6px;
    }

    .actual-weight-field .ls-input {
        width: 100%;
    }

    .actual-weight-field small {
        color: #94a5ba;
        font-size: 9px;
        margin-top: 5px;
    }

    /* ANTREAN */

    .queue-item {
        padding: 7px;
        background: #f5f8fc;
        border-radius: 7px;
        margin-bottom: 5px;
        min-width: 125px;
    }

    .queue-item strong {
        color: #315b99;
        display: block;
    }

    .queue-badge {
        display: inline-block;
        margin-top: 5px;
        background: #eaf1fc;
        color: #315b99;
        border-radius: 15px;
        padding: 4px 7px;
        font-size: 9px;
    }

    .queue-badge.queue-waiting {
        background: #f0f3f8;
        color: #64748b;
    }

    .queue-badge.queue-called {
        background: #fff0df;
        color: #c47a22;
    }

    .queue-badge.queue-in-progress {
        background: #f0ebff;
        color: #8460ce;
    }

    .queue-badge.queue-completed {
        background: #e4f8eb;
        color: #16834b;
    }

    .queue-badge.queue-skipped {
        background: #fff0f0;
        color: #d33c3c;
    }

    .no-queue {
        color: #d18b36;
        font-size: 10px;
    }

    /* PEMBAYARAN DAN STATUS */

    .payment-badge,
    .transaction-status {
        display: inline-block;
        border-radius: 20px;
        padding: 6px 9px;
        font-size: 9px;
        white-space: nowrap;
    }

    .payment-badge.unpaid {
        background: #fff1df;
        color: #bd701c;
    }

    .payment-badge.paid {
        background: #e4f8eb;
        color: #16834b;
    }

    .transaction-status {
        background: #eaf1fc;
        color: #315b99;
    }

    .transaction-status.status-processing {
        background: #f0ebff;
        color: #8460ce;
    }

    .transaction-status.status-completed {
        background: #e4f8eb;
        color: #16834b;
    }

    .transaction-status.status-cancelled {
        background: #fff0f0;
        color: #d33c3c;
    }

    /* AKSI */

    .action-buttons {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 9px;
    }

    .detail-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #315b99;
        font-weight: 700;
        font-size: 10px;
        white-space: nowrap;
    }

    .verify-form {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .verify-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 11px;
        background: #e8f7ee;
        color: #16834b;
        border: 1px solid #c8ebd5;
        border-radius: 7px;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: .2s;
    }

    .verify-button:hover {
        background: #d7f1e1;
    }

    .verified-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 9px;
        background: #e8f7ee;
        color: #16834b;
        border-radius: 20px;
        font-size: 9px;
        white-space: nowrap;
    }

    .waiting-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #c47a22;
        font-size: 9px;
        font-weight: 600;
    }

    /* EMPTY STATE */

    .empty-state {
        text-align: center;
        padding: 55px 15px;
    }

    .empty-state i {
        font-size: 28px;
        color: #91a2b8;
        margin-bottom: 15px;
    }

    .empty-state h4 {
        color: #536b89;
        font-size: 13px;
    }

    .empty-state p {
        color: #94a5ba;
        font-size: 11px;
    }

    /* PAGINATION */

    .pagination-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        margin-top: 20px;
        color: #91a2b8;
        font-size: 10px;
    }

    /* NOTIFIKASI */

    .alert-success,
    .alert-error {
        padding: 13px 16px;
        border-radius: 9px;
        margin-bottom: 18px;
    }

    .alert-success {
        background: #e9f9ef;
        color: #16834b;
    }

    .alert-error {
        background: #fff0f0;
        color: #d33c3c;
    }

    /* RESPONSIVE */

    @media(max-width: 900px) {
        .stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 600px) {
        .stat-grid {
            grid-template-columns: 1fr;
        }

        .page-heading {
            flex-direction: column;
            align-items: flex-start;
        }

        .filter-form>* {
            width: 100%;
        }

        .transaction-card {
            padding: 15px;
        }

        .actual-weight-field {
            width: 100%;
        }
    }
</style>

@endpush