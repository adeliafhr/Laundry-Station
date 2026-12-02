@extends('pegawai.layout.app')

@section('title', 'Dashboard Pegawai')
@section('page-title', 'Dashboard Pegawai')

@push('styles')
<style>
    .dashboard-form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .dashboard-form-grid.service-weight-row {
        grid-template-columns: minmax(0, 2fr) minmax(220px, 1fr);
        align-items: start;
    }

    .dashboard-form-footer-single {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        border-top: 1px solid #e5eaf3;
        padding-top: 14px;
        margin-top: 14px;
    }

    .dashboard-form-footer-single .footer-note {
        font-size: 13px;
        color: #8a94a6;
    }

    .dashboard-form-footer-single .footer-link {
        font-size: 14px;
        font-weight: 600;
        color: #234b8f;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .dashboard-form-footer-single .footer-link:hover {
        color: #16396f;
    }

    @media (max-width: 991.98px) {
        .dashboard-form-grid.service-weight-row {
            grid-template-columns: 1fr;
        }

        .dashboard-form-footer-single {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    .dashboard-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .dashboard-heading h1 {
        margin: 0;
        color: #183153;
        font-size: 25px;
        font-weight: 800;
    }

    .dashboard-heading p {
        margin-top: 6px;
        color: #8193ad;
        font-size: 12px;
    }

    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .stat-card {
        min-width: 0;
        padding: 17px;
        border: 1px solid #e0e8f2;
        border-radius: 13px;
        background: #fff;
    }

    .stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .stat-title {
        color: #8193ad;
        font-size: 11px;
        line-height: 1.5;
    }

    .stat-icon {
        display: flex;
        width: 38px;
        height: 38px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #edf3ff;
        color: #315b99;
        font-size: 15px;
    }

    .stat-icon.green {
        background: #dcfce7;
        color: #15945b;
    }

    .stat-icon.orange {
        background: #fff0df;
        color: #bd741e;
    }

    .stat-value {
        margin-top: 12px;
        color: #183153;
        font-size: 25px;
        font-weight: 800;
    }

    .stat-description {
        margin-top: 4px;
        color: #899bb2;
        font-size: 10px;
    }

    /*
     * Setiap baris memakai stretch.
     * Kedua card dalam satu baris akan selalu sama tinggi,
     * termasuk saat isi card kanan lebih sedikit.
     */
    .dashboard-row {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(310px, .85fr);
        gap: 16px;
        align-items: stretch;
        margin-bottom: 17px;
    }

    .dashboard-panel {
        display: flex;
        flex-direction: column;
        width: 100%;
        height: auto;
        min-width: 0;
        padding: 18px;
    }

    .panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }

    .panel-heading h2 {
        color: #183153;
        font-size: 14px;
        font-weight: 700;
    }

    .panel-heading p {
        margin-top: 4px;
        color: #899bb2;
        font-size: 10px;
        line-height: 1.5;
    }

    .panel-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0;
        border: 0;
        background: transparent;
        color: #315b99;
        font-size: 10px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
    }

    .panel-link:hover {
        color: #183153;
        text-decoration: underline;
    }

    .panel-body {
        flex: 1;
        min-height: 0;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .form-field {
        min-width: 0;
    }

    .form-field.full {
        grid-column: 1/-1;
    }

    .form-label {
        display: block;
        margin-bottom: 6px;
        color: #405875;
        font-size: 10px;
        font-weight: 700;
    }

    .dashboard-input {
        display: block;
        width: 100%;
        min-height: 39px;
        padding: 9px 11px;
        border: 1px solid #dce5f0;
        border-radius: 8px;
        background: #fff;
        color: #263d5b;
        font-size: 11px;
        outline: none;
    }

    .dashboard-input:focus {
        border-color: #7396c5;
        box-shadow: 0 0 0 3px rgba(49, 91, 153, .08);
    }


    /* Pencarian pelanggan dengan autocomplete */
    .customer-search-wrap {
        position: relative;
    }

    .customer-search-results {
        position: absolute;
        z-index: 30;
        top: calc(100% + 5px);
        left: 0;
        right: 0;
        max-height: 230px;
        overflow-y: auto;
        padding: 5px;
        border: 1px solid #dce5f0;
        border-radius: 9px;
        background: #fff;
        box-shadow: 0 12px 28px rgba(24, 49, 83, .13);
    }

    .customer-search-results[hidden] {
        display: none;
    }

    .customer-option {
        display: flex;
        width: 100%;
        flex-direction: column;
        gap: 4px;
        padding: 10px 11px;
        border: 0;
        border-radius: 7px;
        background: #fff;
        color: #263d5b;
        text-align: left;
        cursor: pointer;
    }

    .customer-option:hover,
    .customer-option:focus {
        background: #eef4fd;
        outline: none;
    }

    .customer-option-name {
        font-size: 11px;
        font-weight: 700;
    }

    .customer-option-meta {
        color: #899bb2;
        font-size: 9px;
    }

    .customer-search-feedback {
        min-height: 14px;
        margin-top: 5px;
        color: #899bb2;
        font-size: 9px;
        line-height: 1.5;
    }

    .customer-search-feedback.selected {
        color: #087c47;
        font-weight: 700;
    }

    .weight-validation-message {
        margin-top: 5px;
        color: #b42318;
        font-size: 10px;
        line-height: 1.5;
    }

    .weight-validation-message[hidden] {
        display: none;
    }

    .form-help {
        margin-top: 5px;
        color: #91a0b4;
        font-size: 9px;
        line-height: 1.5;
    }

    .form-error {
        margin-top: 5px;
        color: #b42318;
        font-size: 10px;
    }

    .service-type-switch {
        display: flex;
        gap: 5px;
        padding: 4px;
        border-radius: 9px;
        background: #edf2f8;
    }

    .service-type-button {
        flex: 1;
        min-height: 34px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #526780;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
    }

    .service-type-button.active {
        background: #315b99;
        color: #fff;
        box-shadow: 0 2px 5px rgba(20, 50, 90, .12);
    }

    .payment-fixed {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-height: 39px;
        padding: 9px 11px;
        border: 1px solid #dce5f0;
        border-radius: 8px;
        background: #f5f7fb;
        color: #405875;
        font-size: 10px;
    }

    .payment-fixed strong {
        color: #315b99;
    }

    .transaction-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 12px;
        padding: 11px 13px;
        border-radius: 9px;
        background: #eef4fd;
    }

    .transaction-total-copy {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 4px;
    }

    .transaction-total span {
        color: #536b89;
        font-size: 11px;
    }

    .transaction-total small {
        color: #8193ad;
        font-size: 9px;
        line-height: 1.4;
    }

    .transaction-total strong {
        flex: none;
        color: #315b99;
        font-size: 17px;
        font-weight: 800;
        white-space: nowrap;
    }

    .form-submit {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        width: 100%;
        min-height: 41px;
        margin-top: 12px;
        padding: 10px 14px;
        border: 0;
        border-radius: 8px;
        background: #315b99;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .form-submit:hover {
        background: #244779;
    }

    .form-submit:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .verification-list,
    .queue-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .verification-item,
    .queue-item {
        padding: 11px 12px;
        border: 1px solid #e2e9f2;
        border-radius: 9px;
        background: #f8faff;
    }

    .verification-top,
    .queue-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .verification-code,
    .queue-number {
        color: #315b99;
        font-size: 10px;
        font-weight: 800;
    }

    .verification-item h3,
    .queue-customer {
        margin-top: 7px;
        color: #263d5b;
        font-size: 11px;
        font-weight: 700;
    }

    .verification-item p,
    .queue-service {
        margin-top: 4px;
        color: #8798af;
        font-size: 9px;
        line-height: 1.5;
    }

    .verification-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-top: 9px;
        padding-top: 8px;
        border-top: 1px solid #e4eaf2;
    }

    .verification-price {
        color: #315b99;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .small-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 7px 9px;
        border-radius: 7px;
        background: #315b99;
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .small-action:hover {
        background: #244779;
        color: #fff;
    }

    .panel-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
        padding-top: 11px;
        border-top: 1px solid #edf1f6;
    }

    .panel-footer-note {
        color: #91a0b4;
        font-size: 9px;
    }

    .status-label {
        display: inline-block;
        padding: 5px 8px;
        border-radius: 20px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 9px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-label.success {
        background: #dcfce7;
        color: #087c47;
    }

    .status-label.warning {
        background: #fff0df;
        color: #b56c18;
    }

    .status-label.danger {
        background: #fee2e2;
        color: #b42318;
    }

    .status-label.info {
        background: #eaf1fc;
        color: #315b99;
    }

    .queue-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .queue-meta span {
        padding: 5px 7px;
        border-radius: 5px;
        background: #eef2f8;
        color: #647994;
        font-size: 9px;
    }

    .machine-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .machine-item {
        min-width: 0;
        padding: 11px;
        border: 1px solid #e2e9f2;
        border-radius: 9px;
        background: #fff;
    }

    .machine-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
    }

    .machine-code {
        color: #315b99;
        font-size: 11px;
        font-weight: 800;
    }

    .machine-type {
        margin-top: 5px;
        color: #899bb2;
        font-size: 9px;
    }

    .machine-customer {
        margin-top: 9px;
        color: #536b89;
        font-size: 9px;
        line-height: 1.5;
    }

    .machine-capacity {
        margin-top: 5px;
        color: #91a0b4;
        font-size: 9px;
    }

    .empty-state {
        display: flex;
        flex: 1;
        min-height: 120px;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 20px 12px;
        color: #91a0b4;
        text-align: center;
    }

    .empty-state i {
        margin-bottom: 9px;
        font-size: 23px;
    }

    .empty-state strong {
        margin-bottom: 5px;
        color: #536b89;
        font-size: 11px;
    }

    .empty-state p {
        font-size: 9px;
        line-height: 1.5;
    }

    .transaction-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .transaction-table {
        width: 100%;
        min-width: 620px;
        border-collapse: collapse;
    }

    .transaction-table th {
        padding: 11px 9px;
        background: #f0f4fa;
        color: #6d819c;
        font-size: 10px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .transaction-table th:first-child {
        border-radius: 7px 0 0 7px;
    }

    .transaction-table th:last-child {
        border-radius: 0 7px 7px 0;
    }

    .transaction-table td {
        padding: 12px 9px;
        border-bottom: 1px solid #edf1f6;
        color: #405875;
        font-size: 10px;
        vertical-align: middle;
    }

    .transaction-table tr:last-child td {
        border-bottom: 0;
    }

    .table-code {
        color: #315b99;
        font-weight: 800;
        text-decoration: none;
    }

    .table-code:hover {
        text-decoration: underline;
    }

    .table-name {
        color: #263d5b;
        font-weight: 700;
    }

    .table-muted {
        margin-top: 4px;
        color: #91a0b4;
        font-size: 9px;
    }

    .dashboard-note {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 17px;
        padding: 13px 15px;
        border: 1px solid #dce8f7;
        border-radius: 10px;
        background: #edf4ff;
        color: #536b89;
        font-size: 10px;
        line-height: 1.7;
    }

    .dashboard-note i {
        margin-top: 2px;
        color: #315b99;
        font-size: 15px;
    }

    /* MODAL DAFTAR VERIFIKASI */
    .verification-modal {
        width: min(680px, calc(100% - 24px));
        max-width: 680px;
        max-height: 82vh;
        padding: 0;
        overflow: hidden;
        border: 1px solid #dce5f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 24px 70px rgba(22, 43, 73, .25);
    }

    .verification-modal::backdrop {
        background: rgba(20, 35, 55, .48);
        backdrop-filter: blur(2px);
    }

    .verification-modal-inner {
        display: flex;
        max-height: 82vh;
        flex-direction: column;
    }

    .verification-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 17px 19px;
        border-bottom: 1px solid #e8edf4;
    }

    .verification-modal-header h2 {
        color: #183153;
        font-size: 15px;
        font-weight: 800;
    }

    .verification-modal-header p {
        margin-top: 4px;
        color: #899bb2;
        font-size: 10px;
    }

    .modal-close {
        display: flex;
        width: 32px;
        height: 32px;
        flex: none;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 8px;
        background: #f0f4fa;
        color: #526780;
        cursor: pointer;
    }

    .verification-modal-body {
        overflow-y: auto;
        padding: 15px 19px 19px;
    }

    .modal-verification-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 12px;
        border: 1px solid #e2e9f2;
        border-radius: 9px;
        margin-bottom: 9px;
    }

    .modal-verification-row:last-child {
        margin-bottom: 0;
    }

    .modal-verification-row h3 {
        margin-top: 5px;
        color: #263d5b;
        font-size: 11px;
        font-weight: 700;
    }

    .modal-verification-row p {
        margin-top: 4px;
        color: #899bb2;
        font-size: 9px;
    }

    .dashboard-alert {
        margin-bottom: 14px;
        padding: 11px 13px;
        border: 1px solid #b9e6ce;
        border-radius: 9px;
        background: #edfff4;
        color: #087c47;
        font-size: 11px;
    }

    .dashboard-error-box {
        margin-bottom: 14px;
        padding: 11px 13px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fff1f2;
        color: #b42318;
        font-size: 10px;
    }

    @media(max-width:1100px) {
        .dashboard-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-row {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width:600px) {
        .dashboard-heading h1 {
            font-size: 21px;
        }

        .dashboard-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .stat-card {
            padding: 12px;
        }

        .stat-value {
            font-size: 21px;
        }

        .dashboard-panel {
            padding: 13px;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-field.full {
            grid-column: auto;
        }

        .machine-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .panel-heading {
            align-items: flex-start;
        }
    }
</style>
@endpush

@section('content')

{{-- HEADER DASHBOARD --}}
<section class="dashboard-heading">
    <div>
        <h1>Dashboard Pegawai</h1>
        <p>
            Selamat bekerja, {{ auth()->user()->name }}.
            Berikut ringkasan operasional Laundry Station hari ini.
        </p>

        <p style="margin-top:10px;color:#315b99;font-weight:600;">
            <i class="fa-regular fa-calendar mr-1"></i>
            {{ now()->translatedFormat('l, d F Y') }}
        </p>
    </div>

    <span class="ls-badge">
        <i class="fa-solid fa-circle-check mr-1"></i>
        Shift Aktif
    </span>
</section>

@if(session('success'))
<div class="dashboard-alert">
    <i class="fa-solid fa-circle-check mr-1"></i>
    {{ session('success') }}
</div>
@endif

@if($errors->any())
<div class="dashboard-error-box">
    <strong>Transaksi belum berhasil disimpan.</strong>
    <ul style="margin:6px 0 0 16px;list-style:disc;">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- 6 KARTU STATISTIK --}}
<section class="dashboard-stats">

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Transaksi Hari Ini</span>
            <span class="stat-icon"><i class="fa-solid fa-receipt"></i></span>
        </div>
        <div class="stat-value">{{ $todayTransactions }}</div>
        <p class="stat-description">Total pesanan masuk hari ini</p>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Menunggu Verifikasi</span>
            <span class="stat-icon orange"><i class="fa-solid fa-clock"></i></span>
        </div>
        <div class="stat-value">{{ $pendingVerification }}</div>
        <p class="stat-description">Transaksi yang membutuhkan tindakan pegawai</p>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Antrean Aktif</span>
            <span class="stat-icon"><i class="fa-solid fa-list-ol"></i></span>
        </div>
        <div class="stat-value">{{ $activeQueues }}</div>
        <p class="stat-description">Antrean yang belum selesai</p>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Pembayaran Tertunda</span>
            <span class="stat-icon orange"><i class="fa-solid fa-money-bill-transfer"></i></span>
        </div>
        <div class="stat-value">{{ $pendingPayments }}</div>
        <p class="stat-description">Pembayaran tunai yang belum lunas</p>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Mesin Cuci Tersedia</span>
            <span class="stat-icon green"><i class="fa-solid fa-soap"></i></span>
        </div>
        <div class="stat-value">{{ $availableWashers }} / {{ $washerTotal }}</div>
        <p class="stat-description">Mesin cuci siap digunakan</p>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-title">Pengering Tersedia</span>
            <span class="stat-icon green"><i class="fa-solid fa-wind"></i></span>
        </div>
        <div class="stat-value">{{ $availableDryers }} / {{ $dryerTotal }}</div>
        <p class="stat-description">Mesin pengering siap digunakan</p>
    </article>

</section>

{{-- BARIS 1: FORM TRANSAKSI DAN VERIFIKASI --}}
<section class="dashboard-row">

    {{-- BUAT TRANSAKSI BARU --}}
    <div class="ls-card dashboard-panel">

        <div class="panel-heading">
            <div>
                <h2><i class="fa-solid fa-plus-circle mr-1"></i> Buat Transaksi Baru</h2>
                <p>Input pesanan pelanggan yang datang langsung ke Laundry Station.</p>
            </div>
            <span class="ls-badge">Input Pegawai</span>
        </div>

        <div class="panel-body">

            @if($errors->any())
            <div class="dashboard-error-box mb-3">
                {{ $errors->first() }}
            </div>
            @endif

            @if($regularServices->isEmpty() && $selfServices->isEmpty())
            <div class="dashboard-error-box">
                Belum ada layanan aktif. Aktifkan layanan terlebih dahulu.
            </div>
            @endif

            <form action="{{ route('cashier.dashboard.transactions.store') }}"
                method="POST"
                id="dashboardTransactionForm">
                @csrf

                <input type="hidden"
                    name="service_type"
                    id="dashboardServiceType"
                    value="{{ old('service_type', 'regular') }}">

                <div class="form-grid">

                    <div class="form-field full">
                        <label class="form-label" for="dashboardCustomerSearch">
                            Cari Nama Pelanggan
                        </label>

                        <div class="customer-search-wrap">
                            <input type="text"
                                id="dashboardCustomerSearch"
                                class="dashboard-input"
                                data-search-url="{{ route('cashier.dashboard.customers.search') }}"
                                placeholder="Ketik nama pelanggan, misalnya Sawa..."
                                autocomplete="off"
                                autocapitalize="words"
                                aria-autocomplete="list"
                                aria-controls="dashboardCustomerResults"
                                aria-expanded="false"
                                required>

                            <input type="hidden"
                                name="customer_id"
                                id="dashboardCustomerId"
                                value="">

                            <div class="customer-search-results"
                                id="dashboardCustomerResults"
                                role="listbox"
                                hidden></div>
                        </div>

                        <p class="customer-search-feedback" id="dashboardCustomerFeedback">
                            Ketik minimal 2 huruf, lalu pilih nama pelanggan dari hasil pencarian.
                        </p>

                        @error('customer_id')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-field full">
                        <label class="form-label">Jenis Transaksi</label>

                        <div class="service-type-switch">
                            <button type="button"
                                class="service-type-button"
                                id="dashboardRegularButton">
                                <i class="fa-solid fa-shirt mr-1"></i>
                                Reguler / Drop Off
                            </button>

                            <button type="button"
                                class="service-type-button"
                                id="dashboardCoinButton">
                                <i class="fa-solid fa-soap mr-1"></i>
                                Self Service / Coin
                            </button>
                        </div>
                    </div>

                    <div class="form-field full dashboard-form-grid service-weight-row">
                        <div class="form-field">
                            <label for="dashboardService" class="form-label">Pilih Layanan Laundry</label>
                            <select
                                name="service_id"
                                id="dashboardService"
                                class="dashboard-input"
                                required>
                                <option value="">-- Pilih layanan --</option>

                                @foreach ($regularServices as $service)
                                <option
                                    value="{{ $service->id }}"
                                    data-type="regular"
                                    data-name="{{ strtolower($service->name) }}"
                                    data-price="{{ $service->price }}"
                                    {{ old('service_id') == $service->id ? 'selected' : '' }}>
                                    {{ $service->name }} — Rp{{ number_format($service->price, 0, ',', '.') }}
                                </option>
                                @endforeach

                                @foreach ($selfServices as $service)
                                <option
                                    value="{{ $service->id }}"
                                    data-type="coin"
                                    data-name="{{ strtolower($service->name) }}"
                                    data-price="{{ $service->price }}"
                                    {{ old('service_id') == $service->id ? 'selected' : '' }}>
                                    {{ $service->name }} — Rp{{ number_format($service->price, 0, ',', '.') }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="dashboardWeight" class="form-label">Berat Cucian (kg)</label>
                            <input
                                type="number"
                                step="0.1"
                                min="0.1"
                                max="100"
                                name="weight_input"
                                id="dashboardWeight"
                                class="dashboard-input"
                                value="{{ old('weight_input') }}"
                                placeholder="Contoh: 8"
                                required>

                            <p class="form-help" id="dashboardWeightHelp">
                                Reguler: setiap paket maksimal 8 kg. Contoh 9 kg otomatis dihitung 2 paket.
                            </p>

                            <p class="weight-validation-message" id="dashboardWeightError" hidden></p>
                        </div>
                    </div>

                    <div class="form-field full" id="dashboardRewardOption" hidden>
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-900">
                            <input type="checkbox"
                                name="use_reward"
                                id="dashboardUseReward"
                                value="1"
                                class="mt-0.5"
                                @checked(old('use_reward'))>
                            <span>Gunakan 1 reward gratis untuk Self Service Cuci Saja</span>
                        </label>
                        <p class="form-help" id="dashboardRewardHelp">
                            Reward hanya berlaku untuk layanan Self Service Cuci Saja.
                        </p>
                        @error('use_reward')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-field full">
                        <label class="form-label">Metode Pembayaran</label>

                        <div class="payment-fixed">
                            <span id="dashboardPaymentMethodLabel">
                                <i class="fa-solid fa-money-bill-wave mr-1"></i>
                                Tunai (Cash)
                            </span>
                            <strong id="dashboardPaymentStatusLabel">Menunggu verifikasi</strong>
                        </div>

                        <p class="form-help" id="dashboardPaymentHelp">
                            Status awal transaksi adalah Menunggu Verifikasi. Pegawai akan memeriksa berat aktual dan menyelesaikan pembayaran pada tahap verifikasi.
                        </p>
                    </div>

                    <div class="form-field full">
                        <label class="form-label" for="dashboardNotes">
                            Catatan Transaksi (Opsional)
                        </label>

                        <textarea name="notes"
                            id="dashboardNotes"
                            class="dashboard-input"
                            rows="2"
                            maxlength="1000"
                            placeholder="Contoh: Pisahkan baju putih">{{ old('notes') }}</textarea>

                        @error('notes')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="transaction-total">
                    <div class="transaction-total-copy">
                        <span>Total Estimasi Pembayaran</span>
                        <small id="dashboardCalculationNote">
                            Pilih layanan dan masukkan berat cucian.
                        </small>
                    </div>
                    <strong id="dashboardEstimatedTotal">—</strong>
                </div>

                <button type="submit"
                    class="form-submit"
                    id="dashboardSubmitButton"
                    @disabled($regularServices->isEmpty() && $selfServices->isEmpty())>
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Transaksi
                </button>

            </form>
        </div>
    </div>

    {{-- MENUNGGU VERIFIKASI --}}
    <div class="ls-card dashboard-panel">

        <div class="panel-heading">
            <div>
                <h2><i class="fa-solid fa-clipboard-check mr-1"></i> Menunggu Verifikasi</h2>
                <p>Transaksi yang membutuhkan tindakan konfirmasi pegawai.</p>
            </div>

            <span class="status-label warning">
                {{ $pendingVerification }} Pending
            </span>
        </div>

        <div class="panel-body">
            <div class="verification-list">

                @forelse($verificationTransactions->take(3) as $transaction)

                @php
                $isCoin = $transaction->service?->type === 'coin';
                $calledQueue = $transaction->queues->first();
                @endphp

                <article class="verification-item">

                    <div class="verification-top">
                        <span class="verification-code">
                            {{ $transaction->transaction_code }}
                        </span>

                        <span class="status-label warning">
                            {{ $isCoin ? 'Self Service' : 'Reguler' }}
                        </span>
                    </div>

                    <h3>{{ $transaction->user?->name ?? 'Pelanggan' }}</h3>

                    <p>
                        {{ $transaction->service?->name ?? 'Layanan Laundry' }}

                        @if($isCoin && $calledQueue)
                        · {{ $calledQueue->machine?->machine_code ?? 'Menunggu mesin' }}
                        @endif
                    </p>

                    <div class="verification-bottom">
                        <span class="verification-price">
                            Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}
                        </span>

                        <a href="{{ route('cashier.transactions.show', $transaction->id) }}"
                            class="small-action">
                            Periksa
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                </article>

                @empty

                <div class="empty-state">
                    <i class="fa-solid fa-circle-check"></i>
                    <strong>Tidak Ada Verifikasi Tertunda</strong>
                    <p>Semua transaksi yang membutuhkan konfirmasi sudah diproses.</p>
                </div>

                @endforelse

            </div>
        </div>

        @if($pendingVerification > 0)
        <div class="panel-footer" style="justify-content:flex-end;">
            <button type="button"
                class="panel-link"
                id="openVerificationModal">
                Lihat Selengkapnya
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </div>
        @endif

    </div>

</section>

{{-- BARIS 2: ANTREAN DAN MONITORING MESIN --}}
<section class="dashboard-row">

    {{-- ANTREAN BERJALAN --}}
    <div class="ls-card dashboard-panel">

        <div class="panel-heading">
            <div>
                <h2><i class="fa-solid fa-list-ol mr-1"></i> Antrean Berjalan</h2>
                <p>Preview antrean pelanggan dan tahapan penggunaan mesin.</p>
            </div>

            <a href="{{ route('cashier.queues.index') }}" class="panel-link">
                Kelola Antrean
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="panel-body">
            <div class="queue-list">

                @forelse($queuePreview as $queue)

                @php
                if ($queue->status === 'called') {
                $queueLabel = 'Dipanggil';
                $queueClass = 'warning';
                } elseif ($queue->status === 'in_progress') {
                $queueLabel = 'Sedang Diproses';
                $queueClass = 'success';
                } else {
                $queueLabel = 'Menunggu';
                $queueClass = 'info';
                }

                $stageLabel = $queue->stage === 'washer'
                ? 'Mesin Cuci'
                : 'Mesin Pengering';
                @endphp

                <article class="queue-item">

                    <div class="queue-top">
                        <span class="queue-number">
                            Antrean #{{ $queue->queue_number }}
                        </span>

                        <span class="status-label {{ $queueClass }}">
                            {{ $queueLabel }}
                        </span>
                    </div>

                    <div class="queue-customer">
                        {{ $queue->transaction?->user?->name ?? 'Pelanggan' }}
                    </div>

                    <p class="queue-service">
                        {{ $queue->transaction?->service?->name ?? 'Layanan Laundry' }}
                    </p>

                    <div class="queue-meta">
                        <span>{{ $stageLabel }}</span>
                        <span>{{ $queue->machine?->machine_code ?? 'Belum ada mesin' }}</span>
                        <span>{{ $queue->queue_date?->format('d/m/Y') ?? '-' }}</span>
                    </div>

                </article>

                @empty

                <div class="empty-state">
                    <i class="fa-solid fa-list-ol"></i>
                    <strong>Tidak Ada Antrean Aktif</strong>
                    <p>Antrean pelanggan yang aktif akan muncul di sini.</p>
                </div>

                @endforelse

            </div>
        </div>

        <div class="panel-footer" style="justify-content:flex-end;">
            <a href="{{ route('cashier.queues.index') }}" class="panel-link">
                Buka Daftar Antrean
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

    </div>

    {{-- MONITORING MESIN --}}
    <div class="ls-card dashboard-panel">

        <div class="panel-heading">
            <div>
                <h2><i class="fa-solid fa-gears mr-1"></i> Monitoring Mesin</h2>
                <p>Ringkasan mesin cuci dan pengering yang tersedia maupun digunakan.</p>
            </div>

            <a href="{{ route('cashier.machines.index') }}" class="panel-link">
                Lihat Semua
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="panel-body">
            <div class="machine-grid">

                @forelse($machinePreview as $machine)

                @php
                $machineStatus = strtolower((string) $machine->status);

                if ($machineStatus === 'available') {
                $machineLabel = 'Tersedia';
                $machineClass = 'success';
                } elseif ($machineStatus === 'reserved') {
                $machineLabel = 'Direservasi';
                $machineClass = 'info';
                } elseif ($machineStatus === 'in_use') {
                $machineLabel = 'Digunakan';
                $machineClass = 'warning';
                } elseif ($machineStatus === 'maintenance') {
                $machineLabel = 'Perawatan';
                $machineClass = 'danger';
                } elseif ($machineStatus === 'broken') {
                $machineLabel = 'Rusak';
                $machineClass = 'danger';
                } else {
                $machineLabel = ucfirst($machineStatus);
                $machineClass = 'info';
                }

                $machineTypeLabel = $machine->type === 'washer'
                ? 'Mesin Cuci'
                : 'Mesin Pengering';

                $activeUsage = $machine->usages->first();
                $activeQueue = $activeUsage?->queue ?? $machine->queues->first();
                $maintenance = $machine->maintenances->first();
                $activeCustomer = $activeQueue?->transaction?->user?->name;
                @endphp

                <article class="machine-item">

                    <div class="machine-top">
                        <span class="machine-code">{{ $machine->machine_code }}</span>

                        <span class="status-label {{ $machineClass }}">
                            {{ $machineLabel }}
                        </span>
                    </div>

                    <p class="machine-type">{{ $machineTypeLabel }}</p>

                    @if($activeCustomer)
                    <p class="machine-customer">
                        <i class="fa-solid fa-user mr-1"></i>
                        {{ $activeCustomer }}
                    </p>
                    @elseif($maintenance)
                    <p class="machine-customer">
                        <i class="fa-solid fa-wrench mr-1"></i>
                        Sedang dalam perawatan
                    </p>
                    @else
                    <p class="machine-customer">
                        <i class="fa-solid fa-circle-info mr-1"></i>
                        Siap menerima antrean
                    </p>
                    @endif

                    @if($machine->capacity !== null)
                    <p class="machine-capacity">
                        Kapasitas {{ number_format((float) $machine->capacity, 2, ',', '.') }} kg
                    </p>
                    @endif

                </article>

                @empty

                <div class="empty-state" style="grid-column:1/-1;">
                    <i class="fa-solid fa-gears"></i>
                    <strong>Belum Ada Data Mesin</strong>
                    <p>Data mesin akan muncul setelah mesin terdaftar.</p>
                </div>

                @endforelse

            </div>
        </div>

        <div class="panel-footer" style="justify-content:flex-end;">
            <a href="{{ route('cashier.machines.index') }}" class="panel-link">
                Buka Manajemen Mesin
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

    </div>

</section>

{{-- RIWAYAT TRANSAKSI HARI INI --}}
<section class="ls-card dashboard-panel">

    <div class="panel-heading">
        <div>
            <h2><i class="fa-solid fa-clock-rotate-left mr-1"></i> Riwayat Transaksi Hari Ini</h2>
            <p>Lima transaksi terbaru yang dibuat pada {{ now()->translatedFormat('d F Y') }}.</p>
        </div>

        <span class="ls-badge">
            {{ $todayTransactions }} Transaksi
        </span>
    </div>

    @if($recentTransactions->isNotEmpty())

    <div class="transaction-table-wrapper">
        <table class="transaction-table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Layanan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @foreach($recentTransactions as $transaction)

                @php
                $status = strtolower(trim((string) $transaction->status));

                if ($transaction->completed_at || in_array($status, ['completed', 'complete', 'selesai'])) {
                $label = 'Selesai';
                $class = 'success';
                } elseif (in_array($status, ['cancelled', 'canceled', 'dibatalkan'])) {
                $label = 'Dibatalkan';
                $class = 'danger';
                } elseif ($status === 'processing') {
                $label = 'Sedang Diproses';
                $class = 'info';
                } elseif ($status === 'received') {
                $label = 'Diterima';
                $class = 'success';
                } elseif ($transaction->verified_at || $transaction->verified_by) {
                $label = 'Diverifikasi';
                $class = 'success';
                } else {
                $label = 'Menunggu Verifikasi';
                $class = 'warning';
                }
                @endphp

                <tr>
                    <td>
                        <a href="{{ route('cashier.transactions.show', $transaction->id) }}"
                            class="table-code">
                            {{ $transaction->transaction_code }}
                        </a>
                    </td>

                    <td>
                        <span class="table-name">
                            {{ $transaction->user?->name ?? 'Pelanggan' }}
                        </span>
                    </td>

                    <td>
                        {{ $transaction->service?->name ?? 'Layanan' }}
                        <div class="table-muted">
                            {{ $transaction->service?->type === 'coin' ? 'Self Service' : 'Reguler' }}
                        </div>
                    </td>

                    <td style="font-weight:700;white-space:nowrap;">
                        Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}
                    </td>

                    <td>
                        <span class="status-label {{ $class }}">{{ $label }}</span>
                    </td>

                    <td>
                        <a href="{{ route('cashier.transactions.show', $transaction->id) }}"
                            class="panel-link">
                            Detail
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </td>
                </tr>

                @endforeach
            </tbody>
        </table>
    </div>

    @else

    <div class="empty-state">
        <i class="fa-solid fa-receipt"></i>
        <strong>Belum Ada Transaksi Hari Ini</strong>
        <p>Transaksi yang dibuat hari ini akan ditampilkan di sini.</p>
    </div>

    @endif

    <div class="panel-footer" style="justify-content:flex-end;">
        <a href="{{ route('cashier.transactions.history') }}" class="panel-link">
            Lihat Semua Riwayat Transaksi
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>

</section>

{{-- MODAL SELURUH TRANSAKSI YANG MENUNGGU VERIFIKASI --}}
<dialog id="verificationModal" class="verification-modal">
    <div class="verification-modal-inner">

        <div class="verification-modal-header">
            <div>
                <h2>Daftar Lengkap Menunggu Verifikasi</h2>
                <p>{{ $pendingVerification }} transaksi membutuhkan tindakan pegawai.</p>
            </div>

            <button type="button"
                class="modal-close"
                id="closeVerificationModal"
                aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="verification-modal-body">

            @forelse($verificationTransactions as $transaction)

            @php
            $isCoin = $transaction->service?->type === 'coin';
            @endphp

            <article class="modal-verification-row">
                <div>
                    <div class="verification-top">
                        <span class="verification-code">
                            {{ $transaction->transaction_code }}
                        </span>
                        <span class="status-label warning">
                            {{ $isCoin ? 'Self Service' : 'Reguler' }}
                        </span>
                    </div>

                    <h3>{{ $transaction->user?->name ?? 'Pelanggan' }}</h3>

                    <p>
                        {{ $transaction->service?->name ?? 'Layanan Laundry' }}
                        · Rp{{ number_format((float) $transaction->total_amount, 0, ',', '.') }}
                    </p>
                </div>

                <a href="{{ route('cashier.transactions.show', $transaction->id) }}"
                    class="small-action">
                    Buka Transaksi
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </article>

            @empty

            <div class="empty-state">
                <i class="fa-solid fa-circle-check"></i>
                <strong>Tidak Ada Verifikasi Tertunda</strong>
                <p>Semua transaksi sudah diproses.</p>
            </div>

            @endforelse

        </div>
    </div>
</dialog>

<div class="dashboard-note">
    <i class="fa-solid fa-circle-info"></i>
    <div>
        <strong>Informasi Operasional</strong>
        <p>
            Pastikan transaksi pelanggan diverifikasi sesuai jenis layanan.
            Untuk Reguler, lakukan validasi berat aktual sebelum pembayaran dicatat.
            Untuk Self Service, pastikan antrean dan ketersediaan mesin sebelum
            proses penggunaan mesin dilakukan.
        </p>
    </div>
</div>

@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('dashboardTransactionForm');

        // =====================================================
        // 1. PENCARIAN PELANGGAN (AUTOCOMPLETE)
        // =====================================================
        const customerSearch = document.getElementById('dashboardCustomerSearch');
        const customerId = document.getElementById('dashboardCustomerId');
        const customerResults = document.getElementById('dashboardCustomerResults');
        const customerFeedback = document.getElementById('dashboardCustomerFeedback');

        let customerSearchTimer = null;
        let customerSearchRequest = null;
        let selectedCustomerFreeWashBalance = 0;

        function hideCustomerResults() {
            if (!customerResults || !customerSearch) return;

            customerResults.hidden = true;
            customerSearch.setAttribute('aria-expanded', 'false');
        }

        function showCustomerResults() {
            if (!customerResults || !customerSearch) return;

            customerResults.hidden = false;
            customerSearch.setAttribute('aria-expanded', 'true');
        }

        function chooseCustomer(customer) {
            customerId.value = customer.id;
            customerSearch.value = customer.name || '';
            selectedCustomerFreeWashBalance = Number(customer.free_wash_balance || 0);

            const details = [];
            if (customer.phone) details.push(customer.phone);
            if (customer.username) details.push('@' + customer.username);
            if (selectedCustomerFreeWashBalance > 0) {
                details.push(selectedCustomerFreeWashBalance + ' reward gratis');
            }

            customerFeedback.textContent = details.length ?
                'Pelanggan dipilih: ' + customer.name + ' · ' + details.join(' · ') :
                'Pelanggan dipilih: ' + customer.name;

            const rewardOption = document.getElementById('dashboardRewardOption');
            const rewardCheckbox = document.getElementById('dashboardUseReward');
            const rewardHelp = document.getElementById('dashboardRewardHelp');

            if (rewardOption) {
                rewardOption.hidden = selectedCustomerFreeWashBalance < 1;
            }
            if (rewardCheckbox && selectedCustomerFreeWashBalance < 1) {
                rewardCheckbox.checked = false;
            }
            if (rewardHelp && selectedCustomerFreeWashBalance > 0) {
                rewardHelp.textContent = 'Saldo pelanggan: ' + selectedCustomerFreeWashBalance + ' reward. Reward hanya dapat dipakai untuk Self Service Cuci Saja.';
            }

            customerFeedback.classList.add('selected');
            customerSearch.setCustomValidity('');
            hideCustomerResults();

            const serviceSelect = document.getElementById('dashboardService');
            if (serviceSelect) {
                serviceSelect.dispatchEvent(new Event('change'));
            }
        }

        function renderCustomerResults(customers, searchTerm) {
            customerResults.replaceChildren();

            if (!customers.length) {
                const empty = document.createElement('div');
                empty.className = 'customer-option';
                empty.textContent = 'Pelanggan dengan kata "' + searchTerm + '" tidak ditemukan.';
                empty.style.cursor = 'default';
                customerResults.appendChild(empty);
                showCustomerResults();
                customerFeedback.textContent = 'Tidak ada pelanggan yang cocok. Coba kata kunci lain.';
                customerFeedback.classList.remove('selected');
                return;
            }

            customers.forEach(customer => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'customer-option';
                option.setAttribute('role', 'option');

                const name = document.createElement('span');
                name.className = 'customer-option-name';
                name.textContent = customer.name || 'Nama pelanggan';

                const meta = document.createElement('span');
                meta.className = 'customer-option-meta';

                const details = [];
                if (customer.phone) details.push(customer.phone);
                if (customer.username) details.push('@' + customer.username);
                if (Number(customer.free_wash_balance || 0) > 0) {
                    details.push(Number(customer.free_wash_balance) + ' reward gratis');
                }
                meta.textContent = details.join(' · ') || 'Pelanggan aktif';

                option.append(name, meta);

                // Mencegah input kehilangan fokus sebelum pilihan diklik.
                option.addEventListener('mousedown', event => event.preventDefault());
                option.addEventListener('click', () => chooseCustomer(customer));

                customerResults.appendChild(option);
            });

            showCustomerResults();
            customerFeedback.textContent = customers.length + ' pelanggan ditemukan. Pilih salah satu.';
            customerFeedback.classList.remove('selected');
        }

        async function searchCustomers(term) {
            if (!customerSearch || !customerResults) return;

            if (customerSearchRequest) {
                customerSearchRequest.abort();
            }

            customerSearchRequest = new AbortController();

            try {
                const searchUrl = new URL(customerSearch.dataset.searchUrl, window.location.origin);
                searchUrl.searchParams.set('q', term);

                const response = await fetch(searchUrl.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: customerSearchRequest.signal
                });

                if (!response.ok) {
                    throw new Error('Pencarian pelanggan gagal.');
                }

                const customers = await response.json();
                renderCustomerResults(customers, term);
            } catch (error) {
                if (error.name === 'AbortError') return;

                customerResults.replaceChildren();

                const errorMessage = document.createElement('div');
                errorMessage.className = 'customer-option';
                errorMessage.textContent = 'Pencarian gagal. Silakan coba lagi.';
                customerResults.appendChild(errorMessage);

                showCustomerResults();
                customerFeedback.textContent = 'Tidak dapat memuat daftar pelanggan.';
                customerFeedback.classList.remove('selected');
            }
        }

        if (customerSearch && customerId && customerResults && customerFeedback) {
            customerSearch.addEventListener('input', () => {
                // Setiap perubahan teks membatalkan pilihan sebelumnya.
                customerId.value = '';
                selectedCustomerFreeWashBalance = 0;
                customerSearch.setCustomValidity('');
                customerFeedback.classList.remove('selected');

                const rewardOption = document.getElementById('dashboardRewardOption');
                const rewardCheckbox = document.getElementById('dashboardUseReward');
                if (rewardOption) rewardOption.hidden = true;
                if (rewardCheckbox) rewardCheckbox.checked = false;

                const serviceSelect = document.getElementById('dashboardService');
                if (serviceSelect) {
                    serviceSelect.dispatchEvent(new Event('change'));
                }

                const term = customerSearch.value.trim();

                clearTimeout(customerSearchTimer);

                if (term.length < 2) {
                    hideCustomerResults();
                    customerFeedback.textContent = 'Ketik minimal 2 huruf untuk mencari nama pelanggan.';
                    return;
                }

                customerFeedback.textContent = 'Sedang mencari pelanggan...';

                customerSearchTimer = setTimeout(() => {
                    searchCustomers(term);
                }, 250);
            });

            customerSearch.addEventListener('focus', () => {
                const term = customerSearch.value.trim();

                if (term.length >= 2 && !customerId.value) {
                    searchCustomers(term);
                }
            });

            customerSearch.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    hideCustomerResults();
                }

                if (event.key === 'Enter' && !customerResults.hidden) {
                    const firstOption = customerResults.querySelector('button.customer-option');

                    if (firstOption) {
                        event.preventDefault();
                        firstOption.click();
                    }
                }
            });

            customerSearch.addEventListener('blur', () => {
                window.setTimeout(hideCustomerResults, 150);
            });
        }

        // =====================================================
        // 2. PILIH JENIS TRANSAKSI, LAYANAN, DAN BERAT
        // =====================================================
        const typeInput = document.getElementById('dashboardServiceType');
        const regularButton = document.getElementById('dashboardRegularButton');
        const coinButton = document.getElementById('dashboardCoinButton');
        const serviceSelect = document.getElementById('dashboardService');
        const weightInput = document.getElementById('dashboardWeight');
        const weightHelp = document.getElementById('dashboardWeightHelp');
        const weightError = document.getElementById('dashboardWeightError');
        const estimatedTotal = document.getElementById('dashboardEstimatedTotal');
        const calculationNote = document.getElementById('dashboardCalculationNote');

        if (typeInput && regularButton && coinButton && serviceSelect && weightInput) {
            let serviceType = typeInput.value === 'coin' ? 'coin' : 'regular';

            const serviceOptions = Array.from(
                serviceSelect.querySelectorAll('option[data-type]')
            );

            const formatRupiah = value => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(Math.max(0, value || 0));

            function setCalculationSummary(summary) {
                if (calculationNote) {
                    calculationNote.textContent = summary;
                }
            }

            function updateEstimate() {
                const selected = serviceSelect.selectedOptions[0];
                const weight = parseFloat(weightInput.value);
                const rewardOption = document.getElementById('dashboardRewardOption');
                const rewardCheckbox = document.getElementById('dashboardUseReward');
                const rewardHelp = document.getElementById('dashboardRewardHelp');
                const paymentMethodLabel = document.getElementById('dashboardPaymentMethodLabel');
                const paymentStatusLabel = document.getElementById('dashboardPaymentStatusLabel');
                const paymentHelp = document.getElementById('dashboardPaymentHelp');
                const normalizedName = (selected?.dataset.name || '').toLowerCase().replace(/\s+/g, ' ').trim();
                const rewardEligible = serviceType === 'coin' && [
                    'cuci saja',
                    'cuci saja (basah)',
                    'cuci basah'
                ].includes(normalizedName);

                if (!(rewardCheckbox?.checked && rewardEligible)) {
                    if (paymentMethodLabel) {
                        paymentMethodLabel.innerHTML = '<i class="fa-solid fa-money-bill-wave mr-1"></i> Tunai (Cash)';
                    }
                    if (paymentStatusLabel) {
                        paymentStatusLabel.textContent = 'Menunggu verifikasi';
                    }
                    if (paymentHelp) {
                        paymentHelp.textContent = 'Status awal transaksi adalah Menunggu Verifikasi. Pegawai akan memeriksa berat aktual dan menyelesaikan pembayaran pada tahap verifikasi.';
                    }
                }

                if (rewardOption) {
                    rewardOption.hidden = selectedCustomerFreeWashBalance < 1;
                }
                if (rewardCheckbox) {
                    rewardCheckbox.disabled = selectedCustomerFreeWashBalance < 1 || !rewardEligible;
                    if (!rewardEligible || selectedCustomerFreeWashBalance < 1) {
                        rewardCheckbox.checked = false;
                    }
                }
                if (rewardHelp && selectedCustomerFreeWashBalance > 0) {
                    rewardHelp.textContent = rewardEligible ?
                        'Saldo pelanggan: ' + selectedCustomerFreeWashBalance + ' reward. Centang untuk membuat layanan Cuci Saja gratis.' :
                        'Reward tersedia, tetapi hanya dapat digunakan untuk Self Service Cuci Saja.';
                }

                if (!selected || !selected.dataset.type || selected.dataset.type !== serviceType) {
                    estimatedTotal.textContent = '—';
                    setCalculationSummary('Pilih layanan untuk melihat perhitungan.');
                    return;
                }

                if (!Number.isFinite(weight) || weight < 0.1) {
                    estimatedTotal.textContent = '—';
                    setCalculationSummary(serviceType === 'coin' ?
                        'Batas Self Service maksimal 8 kg per penggunaan.' :
                        'Reguler dihitung per paket, maksimal 8 kg per paket.');
                    return;
                }

                const price = parseFloat(selected.dataset.price) || 0;
                const serviceName = (selected.dataset.name || '').toLowerCase().trim();
                const formattedWeight = weight.toLocaleString('id-ID');
                let total = 0;
                let summary = '';

                if (serviceType === 'coin') {
                    if (weight > 8) {
                        estimatedTotal.textContent = '—';
                        setCalculationSummary('Self Service maksimal 8 kg. Kurangi berat cucian.');
                        return;
                    }

                    total = price;
                    summary = formattedWeight + ' kg · 1 penggunaan (maks. 8 kg)';
                } else if (serviceName === 'setrika per kg') {
                    total = price * weight;
                    summary = formattedWeight + ' kg × ' + formatRupiah(price) + '/kg';
                } else {
                    const packageCount = Math.ceil(weight / 8);
                    total = price * packageCount;
                    summary = formattedWeight + ' kg → ' + packageCount + ' paket × ' +
                        formatRupiah(price) + '/paket (maks. 8 kg/paket)';
                }

                if (rewardCheckbox?.checked && rewardEligible) {
                    total = 0;
                    summary = 'Reward Stamp digunakan · Self Service Cuci Saja gratis';

                    if (paymentMethodLabel) {
                        paymentMethodLabel.innerHTML = '<i class="fa-solid fa-gift mr-1"></i> Reward Stamp (Gratis)';
                    }
                    if (paymentStatusLabel) {
                        paymentStatusLabel.textContent = 'Tidak perlu pembayaran';
                    }
                    if (paymentHelp) {
                        paymentHelp.textContent = 'Satu voucher reward pelanggan digunakan untuk transaksi ini. Pegawai tetap memverifikasi berat aktual sebelum mesin digunakan.';
                    }
                } else {
                    if (paymentMethodLabel) {
                        paymentMethodLabel.innerHTML = '<i class="fa-solid fa-money-bill-wave mr-1"></i> Tunai (Cash)';
                    }
                    if (paymentStatusLabel) {
                        paymentStatusLabel.textContent = 'Menunggu verifikasi';
                    }
                    if (paymentHelp) {
                        paymentHelp.textContent = 'Status awal transaksi adalah Menunggu Verifikasi. Pegawai akan memeriksa berat aktual dan menyelesaikan pembayaran pada tahap verifikasi.';
                    }
                }

                estimatedTotal.textContent = formatRupiah(total);
                setCalculationSummary(summary);
            }

            function validateCoinWeight() {
                const weight = parseFloat(weightInput.value);

                if (serviceType === 'coin' && Number.isFinite(weight) && weight > 8) {
                    // Kosongkan nilai yang melewati batas agar tidak bisa ikut tersimpan.
                    weightInput.value = '';
                    weightError.hidden = false;
                    weightError.textContent = 'Berat Self Service maksimal 8 kg. Masukkan berat 8 kg atau kurang.';
                } else {
                    weightError.hidden = true;
                    weightError.textContent = '';
                }

                updateEstimate();
            }

            function updateType(nextType) {
                serviceType = nextType;
                typeInput.value = nextType;

                regularButton.classList.toggle('active', nextType === 'regular');
                coinButton.classList.toggle('active', nextType === 'coin');

                serviceOptions.forEach(option => {
                    const visible = option.dataset.type === nextType;
                    option.hidden = !visible;
                    option.disabled = !visible;
                });

                const selected = serviceSelect.selectedOptions[0];

                if (!selected || selected.disabled || selected.dataset.type !== nextType) {
                    const firstAvailable = serviceOptions.find(option => option.dataset.type === nextType);
                    serviceSelect.value = firstAvailable ? firstAvailable.value : '';
                }

                if (nextType === 'coin') {
                    weightInput.max = '8';
                    weightHelp.textContent = 'Self Service maksimal 8 kg untuk satu kali penggunaan. Berat di atas 8 kg tidak dapat disimpan.';
                } else {
                    weightInput.max = '100';
                    weightHelp.textContent = 'Reguler: setiap paket maksimal 8 kg. Contoh 9 kg otomatis dihitung 2 paket.';
                }

                validateCoinWeight();
            }

            regularButton.addEventListener('click', () => updateType('regular'));
            coinButton.addEventListener('click', () => updateType('coin'));

            serviceSelect.addEventListener('change', updateEstimate);
            weightInput.addEventListener('input', validateCoinWeight);

            const rewardCheckbox = document.getElementById('dashboardUseReward');
            if (rewardCheckbox) {
                rewardCheckbox.addEventListener('change', updateEstimate);
            }

            updateType(serviceType);
        }

        // =====================================================
        // 3. VALIDASI FORM SEBELUM DISIMPAN
        // =====================================================
        if (form && customerSearch && customerId) {
            form.addEventListener('submit', event => {
                if (!customerId.value) {
                    event.preventDefault();
                    customerSearch.setCustomValidity('Pilih salah satu pelanggan dari hasil pencarian.');
                    customerSearch.reportValidity();
                    customerSearch.focus();
                    customerFeedback.textContent = 'Pilih nama pelanggan dari daftar hasil pencarian, bukan hanya mengetik namanya.';
                    customerFeedback.classList.remove('selected');
                    return;
                }

                customerSearch.setCustomValidity('');

                const type = typeInput ? typeInput.value : 'regular';
                const weight = parseFloat(weightInput ? weightInput.value : '');

                if (type === 'coin' && (!Number.isFinite(weight) || weight > 8)) {
                    event.preventDefault();

                    if (weightError) {
                        weightError.hidden = false;
                        weightError.textContent = 'Self Service maksimal 8 kg. Transaksi belum dapat disimpan.';
                    }

                    if (weightInput) {
                        weightInput.focus();
                    }
                }
            });
        }

        // =====================================================
        // 4. MODAL DAFTAR VERIFIKASI
        // =====================================================
        const modal = document.getElementById('verificationModal');
        const openModal = document.getElementById('openVerificationModal');
        const closeModal = document.getElementById('closeVerificationModal');

        if (modal && openModal) {
            openModal.addEventListener('click', () => {
                if (typeof modal.showModal === 'function') {
                    modal.showModal();
                }
            });
        }

        if (modal && closeModal) {
            closeModal.addEventListener('click', () => modal.close());
        }

        if (modal) {
            modal.addEventListener('click', event => {
                if (event.target === modal) {
                    modal.close();
                }
            });
        }
    })();
</script>
@endpush