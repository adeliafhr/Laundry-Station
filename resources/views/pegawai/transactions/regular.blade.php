
@extends('pegawai.layout.app')

@section('title', 'Transaksi Reguler / Drop Off')

@section('content')

@php
    $statusLabels = [
        'pending' => 'Menunggu Pemeriksaan',
        'received' => 'Diterima Pegawai',
        'processing' => 'Sedang Diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'canceled' => 'Dibatalkan',
    ];

    $statusTones = [
        'pending' => 'warning',
        'received' => 'info',
        'processing' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
        'canceled' => 'danger',
    ];

    $paymentLabels = [
        'unpaid' => 'Belum Lunas',
        'paid' => 'Lunas',
    ];
@endphp

<div class="regular-page">

    {{-- HEADER --}}
    <div class="page-heading">
        <div>
            <div class="breadcrumb">
                Dashboard <i class="fa-solid fa-chevron-right"></i>
                Transaksi <i class="fa-solid fa-chevron-right"></i>
                <span>Reguler</span>
            </div>

            <h1>Transaksi Reguler</h1>
            <p>
                Kelola pesanan Laundry Drop Off, periksa berat aktual,
                verifikasi pembayaran, dan pantau pengerjaan.
            </p>
        </div>

        <div class="page-chip">
            <i class="fa-solid fa-shirt"></i>
            Reguler / Drop Off
        </div>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- STATISTIK --}}
    <div class="stat-grid">

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div class="stat-info">
                <span>Total Transaksi</span>
                <h2>{{ number_format($totalTransactions ?? 0) }}</h2>
                <small>Seluruh pesanan reguler</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
            <div class="stat-info">
                <span>Transaksi Hari Ini</span>
                <h2>{{ number_format($todayTransactions ?? 0) }}</h2>
                <small>Pesanan masuk hari ini</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="stat-info">
                <span>Belum Lunas</span>
                <h2>{{ number_format($unpaidTransactions ?? 0) }}</h2>
                <small>Menunggu pembayaran</small>
            </div>
        </div>

    </div>

    {{-- DAFTAR TRANSAKSI --}}
    <section class="transaction-card">

        <div class="card-heading">
            <div>
                <h2>Daftar Pesanan Reguler</h2>
                <p>
                    Seluruh transaksi Laundry Reguler / Drop Off pelanggan.
                </p>
            </div>

            <div class="total-badge">
                <i class="fa-solid fa-list"></i>
                {{ $transactions->total() }} Pesanan
            </div>
        </div>

        {{-- FILTER --}}
        <form method="GET"
              action="{{ request()->url() }}"
              class="filter-form">

            <input type="hidden" name="type" value="regular">

            <div class="search-field">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode transaksi, nama, atau nomor HP...">
            </div>

            <select name="status" class="filter-input">
                <option value="">Semua Status</option>
                @foreach($statusOptions as $status)
                    <option
                        value="{{ $status }}"
                        @selected(request('status') == $status)>
                        {{ $statusLabels[$status] ?? ucfirst($status) }}
                    </option>
                @endforeach
            </select>

            <select name="payment_status" class="filter-input">
                <option value="">Semua Pembayaran</option>
                @foreach($paymentOptions as $payment)
                    <option
                        value="{{ $payment }}"
                        @selected(request('payment_status') == $payment)>
                        {{ $paymentLabels[$payment] ?? ucfirst($payment) }}
                    </option>
                @endforeach
            </select>

            <input
                type="date"
                name="date_from"
                value="{{ request('date_from') }}"
                class="filter-input"
                title="Tanggal awal">

            <input
                type="date"
                name="date_to"
                value="{{ request('date_to') }}"
                class="filter-input"
                title="Tanggal akhir">

            <button type="submit" class="filter-button">
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <a href="{{ request()->url() }}?type=regular"
               class="reset-button">
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </a>

        </form>

        {{-- INFORMASI --}}
        <div class="table-information">
            <div>
                <i class="fa-solid fa-circle-info"></i>
                Pilih Detail untuk memeriksa dan memproses pesanan pelanggan.
            </div>
        </div>

        {{-- TABEL --}}
        <div class="table-wrapper">

            <table class="transaction-table">

                <thead>
                    <tr>
                        <th>KODE TRANSAKSI</th>
                        <th>PELANGGAN</th>
                        <th>LAYANAN</th>
                        <th>TANGGAL</th>
                        <th>BERAT</th>
                        <th>TOTAL</th>
                        <th>PEMBAYARAN</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($transactions as $transaction)

                        @php
                            $status = strtolower((string) $transaction->status);
                            $payment = strtolower((string) $transaction->payment_status);

                            $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                            $statusTone = $statusTones[$status] ?? 'muted';

                            $paymentLabel = $paymentLabels[$payment] ?? ucfirst($payment);

                            $actualWeightExists = $transaction->actual_weight !== null;
                        @endphp

                        <tr>

                            {{-- KODE --}}
                            <td>
                                <strong class="transaction-code">
                                    {{ $transaction->transaction_code }}
                                </strong>
                            </td>

                            {{-- PELANGGAN --}}
                            <td>
                                <div class="customer-name">
                                    {{ $transaction->user?->name ?? '-' }}
                                </div>
                                <small class="sub-text">
                                    <i class="fa-solid fa-phone"></i>
                                    {{ $transaction->user?->phone ?? '-' }}
                                </small>
                            </td>

                            {{-- LAYANAN --}}
                            <td>
                                <div class="service-name">
                                    {{ $transaction->service?->name ?? '-' }}
                                </div>
                                <span class="service-type">
                                    <i class="fa-solid fa-shirt"></i>
                                    Drop Off
                                </span>
                            </td>

                            {{-- TANGGAL --}}
                            <td>
                                <div class="date-value">
                                    {{ $transaction->created_at?->format('d/m/Y') ?? '-' }}
                                </div>
                                <small class="sub-text">
                                    {{ $transaction->created_at?->format('H:i') ?? '-' }}
                                </small>
                            </td>

                            {{-- BERAT --}}
                            <td>
                                @if($actualWeightExists)
                                    <strong class="weight-value">
                                        {{ number_format((float) $transaction->actual_weight, 2, ',', '.') }}
                                        kg
                                    </strong>
                                    <small class="weight-verified">
                                        <i class="fa-solid fa-circle-check"></i>
                                        Berat aktual
                                    </small>
                                @else
                                    <strong class="weight-pending">
                                        {{ number_format((float) $transaction->weight_input, 2, ',', '.') }}
                                        kg
                                    </strong>
                                    <small class="sub-text">
                                        Berat estimasi
                                    </small>
                                @endif
                            </td>

                            {{-- TOTAL --}}
                            <td>
                                <strong class="transaction-total">
                                    Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}
                                </strong>

                                @if(!$actualWeightExists)
                                    <small class="sub-text">
                                        Estimasi pembayaran
                                    </small>
                                @else
                                    <small class="weight-verified">
                                        Total aktual
                                    </small>
                                @endif
                            </td>

                            {{-- PEMBAYARAN --}}
                            <td>
                                <span class="status-badge
                                    {{ $payment === 'paid' ? 'success' : 'warning' }}">
                                    <i class="fa-solid
                                        {{ $payment === 'paid' ? 'fa-circle-check' : 'fa-clock' }}">
                                    </i>
                                    {{ $paymentLabel }}
                                </span>
                            </td>

                            {{-- STATUS TRANSAKSI --}}
                            <td>
                                <span class="status-badge {{ $statusTone }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td>
                                <a
                                    href="{{ route('cashier.transactions.show', $transaction->id) }}"
                                    class="detail-button">
                                    Detail
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <div class="empty-icon">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>

                                    <strong>Belum Ada Transaksi Reguler</strong>

                                    <p>
                                        Pesanan Reguler / Drop Off pelanggan
                                        akan muncul di halaman ini.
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
                Menampilkan
                {{ $transactions->firstItem() ?? 0 }}
                -
                {{ $transactions->lastItem() ?? 0 }}
                dari {{ $transactions->total() }} transaksi
            </span>

            {{ $transactions->links() }}

        </div>

    </section>

</div>

@endsection

@push('styles')
<style>
.regular-page {
    width: 100%;
    max-width: 100%;
    color: #183153;
}

/* HEADER */

.regular-page .page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.regular-page .breadcrumb {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 10px;
    color: #91a2b8;
    margin-bottom: 12px;
}

.regular-page .breadcrumb i {
    font-size: 8px;
}

.regular-page .breadcrumb span {
    color: #315b99;
    font-weight: 600;
}

.regular-page .page-heading h1 {
    margin: 0;
    font-size: 25px;
    font-weight: 800;
    color: #183153;
}

.regular-page .page-heading p {
    margin: 7px 0 0;
    color: #8498b3;
    font-size: 11px;
    line-height: 1.7;
}

.regular-page .page-chip {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 12px 17px;
    background: #eaf1fc;
    color: #315b99;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* ALERT */

.regular-page .alert {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 14px 17px;
    border-radius: 11px;
    margin-bottom: 18px;
    font-size: 12px;
}

.regular-page .alert-success {
    background: #e9f9ef;
    border: 1px solid #c9efd7;
    color: #16834b;
}

.regular-page .alert-error {
    background: #fff0f0;
    border: 1px solid #f5d0d0;
    color: #d33c3c;
}

.regular-page .alert ul {
    margin: 6px 0 0;
    padding-left: 17px;
}

/* STATISTICS */

.regular-page .stat-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 23px;
}

.regular-page .stat-card {
    display: flex;
    align-items: center;
    gap: 16px;
    background: #fff;
    border: 1px solid #e0e8f2;
    border-radius: 14px;
    padding: 21px;
    box-shadow: 0 3px 12px rgba(35,65,105,.025);
    min-width: 0;
    transition: .2s;
}

.regular-page .stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(35,65,105,.07);
}

.regular-page .stat-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 18px;
}

.regular-page .stat-icon.blue {
    background: #eaf1ff;
    color: #315b99;
}

.regular-page .stat-icon.purple {
    background: #f0ebff;
    color: #8460ce;
}

.regular-page .stat-icon.orange {
    background: #fff0e2;
    color: #e58a32;
}

.regular-page .stat-info span {
    display: block;
    color: #8498b3;
    font-size: 11px;
}

.regular-page .stat-info h2 {
    margin: 6px 0;
    color: #183153;
    font-size: 27px;
    font-weight: 800;
}

.regular-page .stat-info small {
    color: #91a2b8;
    font-size: 10px;
}

/* TRANSACTION CARD */

.regular-page .transaction-card {
    background: #fff;
    border: 1px solid #e0e8f2;
    border-radius: 15px;
    padding: 23px;
    box-shadow: 0 3px 12px rgba(35,65,105,.025);
    min-width: 0;
}

.regular-page .card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 21px;
}

.regular-page .card-heading h2 {
    margin: 0;
    color: #183153;
    font-size: 16px;
    font-weight: 700;
}

.regular-page .card-heading p {
    margin: 6px 0 0;
    color: #8a9db5;
    font-size: 11px;
}

.regular-page .total-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 13px;
    border-radius: 9px;
    background: #eaf1fc;
    color: #315b99;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

/* FILTER */

.regular-page .filter-form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 17px;
}

.regular-page .search-field {
    position: relative;
    flex: 1 1 230px;
    min-width: 180px;
}

.regular-page .search-field i {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a5ba;
    font-size: 12px;
}

.regular-page .search-field input {
    width: 100%;
    height: 39px;
    padding: 0 12px 0 36px;
    border: 1px solid #dce5f0;
    border-radius: 8px;
    font-size: 11px;
    color: #263d5b;
    outline: none;
}

.regular-page .filter-input {
    height: 39px;
    padding: 0 10px;
    border: 1px solid #dce5f0;
    border-radius: 8px;
    background: #fff;
    color: #536b89;
    font-size: 10px;
    outline: none;
    min-width: 125px;
}

.regular-page .search-field input:focus,
.regular-page .filter-input:focus {
    border-color: #7195c6;
    box-shadow: 0 0 0 3px rgba(49,91,153,.08);
}

.regular-page .filter-button,
.regular-page .reset-button {
    height: 39px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    padding: 0 15px;
    border-radius: 8px;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.regular-page .filter-button {
    background: #315b99;
    border: 1px solid #315b99;
    color: #fff;
}

.regular-page .filter-button:hover {
    background: #244878;
}

.regular-page .reset-button {
    background: #f0f3f8;
    color: #536b89;
}

.regular-page .reset-button:hover {
    background: #e3eaf4;
}

/* INFORMATION */

.regular-page .table-information {
    padding: 11px 14px;
    background: #f5f8fd;
    border: 1px solid #e7edf6;
    border-radius: 9px;
    margin-bottom: 15px;
}

.regular-page .table-information div {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #7187a4;
    font-size: 10px;
}

.regular-page .table-information i {
    color: #315b99;
}

/* TABLE */

.regular-page .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e8edf4;
    border-radius: 10px;
}

.regular-page .transaction-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.regular-page .transaction-table thead {
    background: #f5f8fc;
}

.regular-page .transaction-table th {
    padding: 15px 12px;
    text-align: left;
    color: #6d829e;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: .35px;
    white-space: nowrap;
}

.regular-page .transaction-table td {
    padding: 16px 12px;
    border-top: 1px solid #edf1f6;
    color: #536b89;
    font-size: 11px;
    vertical-align: middle;
}

.regular-page .transaction-table tbody tr {
    transition: background .2s;
}

.regular-page .transaction-table tbody tr:hover {
    background: #fafcff;
}

.regular-page .transaction-code {
    color: #315b99;
    font-weight: 700;
    white-space: nowrap;
}

.regular-page .customer-name,
.regular-page .service-name {
    color: #243c5d;
    font-weight: 600;
    margin-bottom: 5px;
}

.regular-page .sub-text {
    display: block;
    margin-top: 5px;
    color: #94a5ba;
    font-size: 10px;
}

.regular-page .sub-text i {
    font-size: 9px;
    margin-right: 3px;
}

.regular-page .service-type {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 7px;
    border-radius: 5px;
    background: #f0f4fa;
    color: #7187a4;
    font-size: 9px;
}

.regular-page .date-value {
    color: #536b89;
    font-weight: 600;
    white-space: nowrap;
}

.regular-page .weight-value {
    color: #16834b;
    white-space: nowrap;
}

.regular-page .weight-pending {
    color: #d18b36;
    white-space: nowrap;
}

.regular-page .weight-verified {
    display: block;
    margin-top: 5px;
    color: #16834b;
    font-size: 9px;
}

.regular-page .weight-verified i {
    margin-right: 3px;
}

.regular-page .transaction-total {
    color: #183153;
    font-weight: 700;
    white-space: nowrap;
}

/* STATUS */

.regular-page .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 600;
    white-space: nowrap;
}

.regular-page .status-badge.warning {
    color: #bd701c;
    background: #fff1df;
}

.regular-page .status-badge.info {
    color: #315b99;
    background: #eaf1fc;
}

.regular-page .status-badge.success {
    color: #16834b;
    background: #e4f8eb;
}

.regular-page .status-badge.danger {
    color: #d33c3c;
    background: #ffebeb;
}

.regular-page .status-badge.muted {
    color: #718096;
    background: #edf1f5;
}

/* DETAIL BUTTON */

.regular-page .detail-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 9px 12px;
    border: 1px solid #dce7f5;
    border-radius: 8px;
    background: #f5f8fd;
    color: #315b99;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    transition: .2s;
}

.regular-page .detail-button:hover {
    background: #315b99;
    color: #fff;
    border-color: #315b99;
}

/* EMPTY STATE */

.regular-page .empty-state {
    padding: 55px 15px;
    text-align: center;
}

.regular-page .empty-icon {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    margin: 0 auto 15px;
    background: #edf2f8;
    color: #91a2b8;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
}

.regular-page .empty-state strong {
    color: #536b89;
    font-size: 13px;
}

.regular-page .empty-state p {
    color: #94a5ba;
    font-size: 11px;
    margin-top: 8px;
}

/* PAGINATION */

.regular-page .pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 20px;
    color: #91a2b8;
    font-size: 10px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .regular-page .stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .regular-page .stat-card:last-child {
        grid-column: span 2;
    }
}

@media(max-width: 700px) {
    .regular-page .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .regular-page .page-heading h1 {
        font-size: 21px;
    }

    .regular-page .stat-grid {
        grid-template-columns: 1fr;
    }

    .regular-page .stat-card:last-child {
        grid-column: auto;
    }

    .regular-page .transaction-card {
        padding: 15px;
    }

    .regular-page .card-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .regular-page .filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .regular-page .filter-form > * {
        width: 100%;
    }

    .regular-page .search-field {
        flex-basis: auto;
    }

    .regular-page .pagination-wrapper {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
@endpush
