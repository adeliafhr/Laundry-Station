@extends('pegawai.layout.app')

@section('title', 'Manajemen Mesin')

@section('content')

<div class="machine-page">

    {{-- HEADER --}}
    <div class="machine-header">
        <div>
            <h1>Manajemen Mesin</h1>
            <p>
                Monitor kondisi mesin cuci dan pengering serta kelola laporan kendala mesin.
            </p>
        </div>

        <div class="machine-header-badge">
            <i class="fa-solid fa-soap"></i>
            Operasional Mesin
        </div>
    </div>


    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="machine-alert success">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="machine-alert danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="machine-alert danger">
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


    {{-- STATISTIK MESIN --}}
    <div class="machine-stat-grid">

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Total Mesin</span>
                <h2>{{ $statistics['total'] }}</h2>
                <small>Seluruh mesin laundry</small>
            </div>
            <div class="stat-icon blue">
                <i class="fa-solid fa-soap"></i>
            </div>
        </div>

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Mesin Tersedia</span>
                <h2>{{ $statistics['available'] }}</h2>
                <small>Siap digunakan</small>
            </div>
            <div class="stat-icon green">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Mesin Direservasi</span>
                <h2>{{ $statistics['reserved'] }}</h2>
                <small>Menunggu konfirmasi pelanggan</small>
            </div>
            <div class="stat-icon purple">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Sedang Digunakan</span>
                <h2>{{ $statistics['in_use'] }}</h2>
                <small>Dalam proses laundry</small>
            </div>
            <div class="stat-icon blue">
                <i class="fa-solid fa-gears"></i>
            </div>
        </div>

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Dalam Perawatan</span>
                <h2>{{ $statistics['maintenance'] }}</h2>
                <small>Sedang ditangani</small>
            </div>
            <div class="stat-icon orange">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
        </div>

        <div class="machine-stat-card">
            <div class="stat-info">
                <span>Mesin Rusak</span>
                <h2>{{ $statistics['broken'] }}</h2>
                <small>Belum dapat digunakan</small>
            </div>
            <div class="stat-icon red">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>

    </div>


    {{-- DAFTAR MESIN --}}
    <div class="machine-panel">

        <div class="panel-heading">
            <div>
                <h3>Monitoring Kondisi Mesin</h3>
                <p>
                    Pantau status, penggunaan, dan ketersediaan seluruh mesin.
                </p>
            </div>

            <span class="machine-count">
                {{ $machines->total() }} Mesin
            </span>
        </div>


        {{-- FILTER --}}
        <form action="{{ route('cashier.machines.index') }}"
            method="GET"
            class="machine-filter">

            <div class="filter-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Cari kode mesin..."
                    value="{{ request('search') }}">
            </div>

            <select name="type">
                <option value="">Semua Jenis Mesin</option>
                <option value="washer"
                    {{ request('type') === 'washer' ? 'selected' : '' }}>
                    Mesin Cuci
                </option>
                <option value="dryer"
                    {{ request('type') === 'dryer' ? 'selected' : '' }}>
                    Pengering
                </option>
            </select>

            <select name="status">
                <option value="">Semua Status</option>
                <option value="available"
                    {{ request('status') === 'available' ? 'selected' : '' }}>
                    Tersedia
                </option>
                <option value="reserved"
                    {{ request('status') === 'reserved' ? 'selected' : '' }}>
                    Direservasi
                </option>
                <option value="in_use"
                    {{ request('status') === 'in_use' ? 'selected' : '' }}>
                    Digunakan
                </option>
                <option value="maintenance"
                    {{ request('status') === 'maintenance' ? 'selected' : '' }}>
                    Perawatan
                </option>
                <option value="broken"
                    {{ request('status') === 'broken' ? 'selected' : '' }}>
                    Rusak
                </option>
            </select>

            <button type="submit" class="machine-button">
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <a href="{{ route('cashier.machines.index') }}"
                class="machine-reset">
                Reset
            </a>

        </form>


        {{-- KARTU MESIN --}}
        <div class="machine-grid">

            @forelse($machines as $machine)


            @php
            $statusLabels = [
            'available' => 'Tersedia',
            'reserved' => 'Direservasi',
            'in_use' => 'Digunakan',
            'maintenance' => 'Perawatan',
            'broken' => 'Rusak',
            ];

            $statusClasses = [
            'available' => 'available',
            'reserved' => 'reserved',
            'in_use' => 'in-use',
            'maintenance' => 'maintenance',
            'broken' => 'broken',
            ];

            // Antrean aktif tanpa status confirmed.
            // Alur antrean: Waiting -> Called -> In Progress -> Completed.
            $activeQueue = $machine->queues
            ->whereIn('status', [
            'called',
            'in_progress',
            ])
            ->sortByDesc('created_at')
            ->first();

            // Penggunaan mesin yang sesuai dengan antrean aktif.
            $usage = $machine->usages
            ->filter(function ($item) use ($activeQueue) {
            return $item->queue
            && $item->queue->id === $activeQueue?->id;
            })
            ->sortByDesc('started_at')
            ->first();

            // Laporan perawatan yang masih berjalan.
            $maintenance = $machine->maintenances
            ->where('status', 'ongoing')
            ->sortByDesc('started_at')
            ->first();

            // Kendala hanya dapat dilaporkan jika mesin tersedia.
            $canReport = $machine->status === 'available';
            @endphp


            <div class="machine-card">

                {{-- CARD HEADER --}}
                <div class="machine-card-top">

                    <div class="machine-identity">
                        <div class="machine-icon">
                            <i class="fa-solid fa-soap"></i>
                        </div>

                        <div>
                            <h4>{{ $machine->machine_code }}</h4>
                            <span>
                                {{ $machine->type === 'washer'
                                        ? 'Mesin Cuci'
                                        : 'Mesin Pengering' }}
                            </span>
                        </div>
                    </div>

                    <span class="machine-status {{ $statusClasses[$machine->status] ?? 'broken' }}">
                        {{ $statusLabels[$machine->status] ?? ucfirst($machine->status) }}
                    </span>

                </div>


                {{-- KAPASITAS --}}
                <div class="machine-capacity">
                    <span>Kapasitas Mesin</span>
                    <strong>
                        {{ number_format((float) $machine->capacity, 2, ',', '.') }} kg
                    </strong>
                </div>


                {{-- INFORMASI PENGGUNAAN --}}
                @if($activeQueue)

                <div class="machine-usage-info">

                    <div class="usage-title">
                        <i class="fa-solid fa-user"></i>
                        Informasi Antrean
                    </div>

                    <strong>
                        {{ $activeQueue->transaction?->user?->name ?? 'Pelanggan' }}
                    </strong>

                    <span>
                        {{ $activeQueue->transaction?->transaction_code ?? '-' }}
                    </span>

                    <span>
                        {{ $activeQueue->transaction?->service?->name ?? '-' }}
                    </span>

                    @if($usage)
                    <div class="usage-time">
                        <i class="fa-regular fa-clock"></i>
                        Mulai:
                        {{ $usage->started_at?->format('H:i') ?? '-' }}
                    </div>
                    @elseif($activeQueue->status === 'called')
                    <div class="usage-time">
                        <i class="fa-solid fa-bell"></i>
                        Menunggu konfirmasi di kasir
                    </div>
                    @endif

                </div>

                @elseif($machine->status === 'maintenance')

                <div class="machine-problem-info">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <div>
                        <strong>Mesin dalam perawatan</strong>
                        <span>
                            {{ $maintenance?->problem_description
                                        ?? 'Sedang ditangani.' }}
                        </span>
                    </div>
                </div>

                @elseif($machine->status === 'broken')

                <div class="machine-problem-info">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <div>
                        <strong>Mesin rusak</strong>
                        <span>Mesin belum dapat digunakan.</span>
                    </div>
                </div>

                @elseif($machine->status === 'available')

                <div class="machine-available-info">
                    <i class="fa-solid fa-circle-check"></i>
                    Mesin siap digunakan
                </div>

                @else

                <div class="machine-available-info">
                    <i class="fa-solid fa-clock"></i>
                    Menunggu proses selanjutnya
                </div>

                @endif


                {{-- CARD FOOTER --}}
                <div class="machine-card-footer">

                    @if($canReport)

                    <button
                        type="button"
                        class="machine-report-button"
                        data-action="{{ route('cashier.machines.maintenance.store', $machine->id) }}"
                        data-machine="{{ $machine->machine_code }}"
                        onclick="openReportModal(this)">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        Laporkan Kendala
                    </button>

                    @else

                    <button
                        type="button"
                        class="machine-report-button disabled"
                        disabled
                        title="Mesin harus bebas dari penggunaan aktif untuk dilaporkan melalui fitur ini.">
                        <i class="fa-solid fa-lock"></i>
                        Tidak Tersedia
                    </button>

                    @endif

                </div>

            </div>

            @empty

            <div class="machine-empty">
                <i class="fa-solid fa-soap"></i>
                <h4>Belum Ada Mesin</h4>
                <p>
                    Data mesin belum tersedia atau tidak ditemukan.
                </p>
            </div>

            @endforelse

        </div>


        {{-- PAGINATION MESIN --}}
        <div class="machine-pagination">
            {{ $machines->links() }}
        </div>

    </div>


    {{-- RIWAYAT LAPORAN KENDALA --}}
    <div class="machine-panel maintenance-panel">

        <div class="panel-heading">
            <div>
                <h3>Riwayat Laporan Kendala</h3>
                <p>
                    Daftar laporan kerusakan dan proses perbaikan mesin.
                </p>
            </div>

            <span class="machine-count">
                {{ $maintenanceReports->total() }} Laporan
            </span>
        </div>


        <div class="maintenance-table-wrapper">

            <table class="maintenance-table">

                <thead>
                    <tr>
                        <th>MESIN</th>
                        <th>JENIS MESIN</th>
                        <th>KENDALA</th>
                        <th>PELAPOR</th>
                        <th>TANGGAL</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($maintenanceReports as $report)

                    <tr>

                        <td>
                            <strong>
                                {{ $report->machine?->machine_code ?? '-' }}
                            </strong>
                        </td>

                        <td>
                            {{ $report->machine?->type === 'washer'
                                    ? 'Mesin Cuci'
                                    : 'Pengering' }}
                        </td>

                        <td class="problem-description">
                            {{ $report->problem_description }}
                        </td>

                        <td>
                            {{ $report->reporter?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $report->started_at?->format('d/m/Y H:i') ?? '-' }}
                        </td>

                        <td>
                            @if($report->status === 'ongoing')

                            <span class="report-status ongoing">
                                Sedang Ditangani
                            </span>

                            @else

                            <span class="report-status completed">
                                Selesai
                            </span>

                            @endif
                        </td>

                        <td>

                            @if($report->status === 'ongoing')

                            <button
                                type="button"
                                class="maintenance-complete-button"
                                data-action="{{ route('cashier.machines.maintenance.complete', $report->id) }}"
                                data-machine="{{ $report->machine?->machine_code ?? '-' }}"
                                onclick="openCompleteModal(this)">
                                Selesaikan
                            </button>

                            @else

                            <span class="completed-text">
                                <i class="fa-solid fa-check"></i>
                                Selesai
                            </span>

                            @endif

                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="7">
                            <div class="maintenance-empty">
                                <i class="fa-solid fa-clipboard-check"></i>
                                <strong>Belum Ada Laporan Kendala</strong>
                                <span>
                                    Laporan kendala mesin akan muncul di sini.
                                </span>
                            </div>
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- PAGINATION LAPORAN --}}
        <div class="machine-pagination">
            {{ $maintenanceReports->links() }}
        </div>

    </div>

</div>


{{-- ==========================================
     MODAL LAPORAN KENDALA
========================================== --}}

<div class="machine-modal" id="reportModal">

    <div class="machine-modal-content">

        <div class="modal-heading">
            <div>
                <h3>Laporkan Kendala Mesin</h3>
                <p>
                    Laporkan masalah yang ditemukan pada mesin.
                </p>
            </div>

            <button type="button"
                class="modal-close"
                onclick="closeMachineModal('reportModal')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>


        <form id="reportForm" method="POST">

            @csrf

            <div class="modal-body">

                <div class="modal-machine-info">
                    <i class="fa-solid fa-soap"></i>
                    <div>
                        <span>Mesin yang dilaporkan</span>
                        <strong id="reportMachineName">-</strong>
                    </div>
                </div>

                <label for="problem_description">
                    Deskripsi Kendala
                    <span>*</span>
                </label>

                <textarea
                    name="problem_description"
                    id="problem_description"
                    rows="5"
                    placeholder="Jelaskan kendala atau kerusakan mesin secara detail..."
                    maxlength="2000"
                    required></textarea>

                <small>
                    Jelaskan masalah mesin agar proses penanganan lebih mudah.
                </small>

            </div>


            <div class="modal-footer">

                <button type="button"
                    class="machine-reset"
                    onclick="closeMachineModal('reportModal')">
                    Batal
                </button>

                <button type="submit" class="machine-button">
                    <i class="fa-solid fa-paper-plane"></i>
                    Kirim Laporan
                </button>

            </div>

        </form>

    </div>

</div>


{{-- ==========================================
     MODAL SELESAIKAN PERBAIKAN
========================================== --}}

<div class="machine-modal" id="completeModal">

    <div class="machine-modal-content">

        <div class="modal-heading">
            <div>
                <h3>Selesaikan Perbaikan</h3>
                <p>
                    Konfirmasi bahwa kendala mesin telah selesai ditangani.
                </p>
            </div>

            <button type="button"
                class="modal-close"
                onclick="closeMachineModal('completeModal')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>


        <form id="completeForm" method="POST">

            @csrf
            @method('PATCH')

            <div class="modal-body">

                <div class="modal-machine-info">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <div>
                        <span>Mesin yang diperbaiki</span>
                        <strong id="completeMachineName">-</strong>
                    </div>
                </div>

                <label for="maintenance_notes">
                    Catatan Perbaikan
                </label>

                <textarea
                    name="notes"
                    id="maintenance_notes"
                    rows="4"
                    maxlength="2000"
                    placeholder="Tambahkan catatan perbaikan jika ada..."></textarea>

                <div class="complete-warning">
                    <i class="fa-solid fa-circle-info"></i>
                    Setelah diselesaikan, status mesin akan diperbarui oleh sistem.
                </div>

            </div>


            <div class="modal-footer">

                <button type="button"
                    class="machine-reset"
                    onclick="closeMachineModal('completeModal')">
                    Batal
                </button>

                <button type="submit" class="machine-button">
                    <i class="fa-solid fa-check"></i>
                    Konfirmasi Selesai
                </button>

            </div>

        </form>

    </div>

</div>

@endsection


@push('styles')

<style>
    /* ========================================
   GENERAL
======================================== */

    .machine-page {
        width: 100%;
        color: #1e3554;
    }

    .machine-page * {
        box-sizing: border-box;
    }

    .machine-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 25px;
    }

    .machine-header h1 {
        font-size: 27px;
        font-weight: 800;
        margin: 0 0 7px;
        color: #183153;
    }

    .machine-header p {
        margin: 0;
        color: #8296b1;
        font-size: 13px;
    }

    .machine-header-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 15px;
        border-radius: 9px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 11px;
        font-weight: 700;
    }


    /* ========================================
   ALERT
======================================== */

    .machine-alert {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 14px 17px;
        margin-bottom: 18px;
        border-radius: 9px;
        font-size: 12px;
    }

    .machine-alert ul {
        margin: 5px 0 0;
        padding-left: 17px;
    }

    .machine-alert.success {
        background: #e8f8ef;
        color: #16834a;
    }

    .machine-alert.danger {
        background: #fff0f0;
        color: #c43d45;
    }


    /* ========================================
   STATISTICS
======================================== */

    .machine-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .machine-stat-card {
        min-width: 0;
        min-height: 125px;
        padding: 20px;

        background: #fff;
        border: 1px solid #e0e8f2;
        border-radius: 14px;

        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .stat-info {
        min-width: 0;
    }

    .stat-info span {
        display: block;
        color: #8195b0;
        font-size: 12px;
    }

    .stat-info h2 {
        margin: 9px 0 5px;
        font-size: 27px;
        color: #183153;
        font-weight: 800;
    }

    .stat-info small {
        color: #91a2b8;
        font-size: 10px;
    }

    .stat-icon {
        width: 45px;
        height: 45px;
        flex-shrink: 0;
        border-radius: 12px;

        display: flex;
        align-items: center;
        justify-content: center;

        font-size: 18px;
    }

    .stat-icon.blue {
        background: #eaf1ff;
        color: #315b99;
    }

    .stat-icon.green {
        background: #dcfce9;
        color: #079653;
    }

    .stat-icon.purple {
        background: #f0e9ff;
        color: #8154d5;
    }

    .stat-icon.orange {
        background: #fff0df;
        color: #d47a16;
    }

    .stat-icon.red {
        background: #ffe8e8;
        color: #d74646;
    }


    /* ========================================
   PANEL
======================================== */

    .machine-panel {
        background: #fff;
        border: 1px solid #e0e8f2;
        border-radius: 15px;
        padding: 23px;
        margin-bottom: 22px;
    }

    .panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 21px;
    }

    .panel-heading h3 {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 700;
        color: #183153;
    }

    .panel-heading p {
        margin: 0;
        font-size: 11px;
        color: #8a9db6;
    }

    .machine-count {
        background: #eaf1fc;
        color: #315b99;
        padding: 7px 12px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }


    /* ========================================
   FILTER
======================================== */

    .machine-filter {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .filter-search {
        position: relative;
        flex: 1;
        min-width: 180px;
    }

    .filter-search i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #92a3b8;
        font-size: 12px;
    }

    .filter-search input {
        width: 100%;
        padding: 11px 12px 11px 35px;
    }

    .machine-filter input,
    .machine-filter select,
    .machine-modal textarea {
        border: 1px solid #dce5f0;
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: #344c69;
        font-family: inherit;
        font-size: 11px;
    }

    .machine-filter select {
        padding: 11px 12px;
        min-width: 150px;
    }

    .machine-filter input:focus,
    .machine-filter select:focus,
    .machine-modal textarea:focus {
        border-color: #315b99;
        box-shadow: 0 0 0 3px rgba(49, 91, 153, .08);
    }

    .machine-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;

        padding: 11px 16px;

        border: none;
        border-radius: 8px;

        background: #315b99;
        color: white;

        font-family: inherit;
        font-size: 11px;
        font-weight: 600;

        cursor: pointer;
        transition: .2s;
    }

    .machine-button:hover {
        background: #244878;
    }

    .machine-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        padding: 11px 15px;

        background: #f0f3f8;
        color: #657a95;

        border: 0;
        border-radius: 8px;

        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }


    /* ========================================
   MACHINE GRID
======================================== */

    .machine-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .machine-card {
        min-width: 0;
        padding: 17px;

        background: #fff;
        border: 1px solid #e1e9f3;
        border-radius: 12px;

        transition: .2s;
    }

    .machine-card:hover {
        border-color: #b9cce6;
        box-shadow: 0 5px 16px rgba(35, 65, 105, .06);
    }

    .machine-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 9px;
    }

    .machine-identity {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .machine-icon {
        width: 39px;
        height: 39px;
        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        background: #eaf1fc;
        color: #315b99;
        border-radius: 10px;
        font-size: 15px;
    }

    .machine-identity h4 {
        margin: 0 0 5px;
        color: #183153;
        font-size: 13px;
        font-weight: 700;
    }

    .machine-identity span {
        color: #91a1b7;
        font-size: 10px;
    }

    .machine-status {
        display: inline-flex;
        padding: 6px 9px;
        border-radius: 20px;
        font-size: 9px;
        font-weight: 700;
        white-space: nowrap;
    }

    .machine-status.available {
        background: #dcfce9;
        color: #13834c;
    }

    .machine-status.reserved {
        background: #f0eaff;
        color: #7952c9;
    }

    .machine-status.in-use {
        background: #eaf1ff;
        color: #315b99;
    }

    .machine-status.maintenance {
        background: #fff0df;
        color: #d17b19;
    }

    .machine-status.broken {
        background: #ffe8e8;
        color: #d33e46;
    }


    /* ========================================
   CAPACITY
======================================== */

    .machine-capacity {
        display: flex;
        align-items: center;
        justify-content: space-between;

        margin-top: 18px;
        padding: 12px 0;

        border-top: 1px solid #edf1f6;
        border-bottom: 1px solid #edf1f6;
    }

    .machine-capacity span {
        color: #8295ae;
        font-size: 10px;
    }

    .machine-capacity strong {
        color: #315b99;
        font-size: 12px;
    }


    /* ========================================
   MACHINE USAGE
======================================== */

    .machine-usage-info {
        display: flex;
        flex-direction: column;
        gap: 6px;

        min-height: 105px;
        padding: 13px 0;

        font-size: 10px;
        color: #8799b1;
    }

    .usage-title {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 3px;
        color: #315b99;
        font-weight: 700;
    }

    .machine-usage-info strong {
        color: #263e5c;
        font-size: 12px;
    }

    .usage-time {
        margin-top: 4px;
        color: #315b99;
    }

    .machine-available-info {
        min-height: 105px;
        display: flex;
        align-items: center;
        gap: 8px;
        color: #14945a;
        font-size: 11px;
        font-weight: 600;
    }

    .machine-problem-info {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-height: 105px;
        padding: 15px 0;
        color: #d17b19;
        font-size: 12px;
    }

    .machine-problem-info>i {
        margin-top: 2px;
    }

    .machine-problem-info div {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .machine-problem-info span {
        color: #8295ae;
        font-size: 10px;
        line-height: 1.6;
    }


    /* ========================================
   CARD FOOTER
======================================== */

    .machine-card-footer {
        padding-top: 12px;
        border-top: 1px solid #edf1f6;
    }

    .machine-report-button {
        width: 100%;
        padding: 10px;

        border: 1px solid #f4d7d1;
        border-radius: 8px;

        background: #fff7f5;
        color: #c65a48;

        font-family: inherit;
        font-size: 10px;
        font-weight: 600;

        cursor: pointer;
        transition: .2s;
    }

    .machine-report-button:hover:not(:disabled) {
        background: #ffebe6;
    }

    .machine-report-button.disabled {
        background: #f4f6f9;
        color: #a4afbd;
        border-color: #e6ebf1;
        cursor: not-allowed;
    }


    /* ========================================
   EMPTY STATE
======================================== */

    .machine-empty {
        grid-column: 1 / -1;
        min-height: 240px;

        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;

        color: #91a3b9;
        text-align: center;
    }

    .machine-empty i {
        font-size: 35px;
        margin-bottom: 15px;
    }

    .machine-empty h4 {
        margin: 0 0 8px;
        color: #506984;
        font-size: 13px;
    }

    .machine-empty p {
        margin: 0;
        font-size: 11px;
    }


    /* ========================================
   MAINTENANCE TABLE
======================================== */

    .maintenance-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .maintenance-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 850px;
    }

    .maintenance-table th {
        padding: 13px 12px;
        background: #f0f4fa;
        color: #758ba7;
        font-size: 9px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .maintenance-table td {
        padding: 15px 12px;
        border-bottom: 1px solid #edf1f6;
        color: #526b88;
        font-size: 10px;
        vertical-align: middle;
    }

    .maintenance-table td strong {
        color: #183153;
    }

    .problem-description {
        max-width: 220px;
        line-height: 1.6;
    }

    .report-status {
        display: inline-flex;
        padding: 6px 9px;
        border-radius: 20px;
        font-size: 9px;
        font-weight: 700;
        white-space: nowrap;
    }

    .report-status.ongoing {
        background: #fff0df;
        color: #d17b19;
    }

    .report-status.completed {
        background: #dcfce9;
        color: #13834c;
    }

    .maintenance-complete-button {
        padding: 8px 11px;
        border: none;
        border-radius: 7px;
        background: #315b99;
        color: white;
        font-family: inherit;
        font-size: 10px;
        cursor: pointer;
    }

    .maintenance-complete-button:hover {
        background: #244878;
    }

    .completed-text {
        color: #13834c;
        font-size: 10px;
        font-weight: 600;
    }

    .maintenance-empty {
        min-height: 170px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 9px;
        color: #8da0b8;
    }

    .maintenance-empty i {
        font-size: 28px;
    }

    .maintenance-empty strong {
        font-size: 12px;
    }

    .maintenance-empty span {
        font-size: 10px;
    }


    /* ========================================
   PAGINATION
======================================== */

    .machine-pagination {
        margin-top: 20px;
    }

    .machine-pagination nav {
        display: flex;
        justify-content: flex-end;
    }


    /* ========================================
   MODAL
======================================== */

    .machine-modal {
        display: none;

        position: fixed;
        inset: 0;
        z-index: 2000;
        overflow-y: auto;
        align-items: flex-start;
        justify-content: center;

        padding: 20px;

        background: rgba(20, 38, 62, .45);
        backdrop-filter: blur(3px);
    }

    .machine-modal.show {
        display: flex;
    }

    .machine-modal-content {
        width: 100%;
        max-width: 490px;

        background: white;
        border-radius: 15px;

        box-shadow: 0 15px 45px rgba(0, 0, 0, .15);

        animation: modalShow .2s ease;
        max-height: calc(100vh - 40px);
        max-height: calc(100dvh - 40px);
        overflow-y: auto;
        margin: auto;
    }

    @keyframes modalShow {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;

        padding: 22px;

        border-bottom: 1px solid #edf1f6;
    }

    .modal-heading h3 {
        margin: 0 0 7px;
        color: #183153;
        font-size: 17px;
    }

    .modal-heading p {
        margin: 0;
        color: #8a9db5;
        font-size: 11px;
    }

    .modal-close {
        border: none;
        background: transparent;
        color: #91a1b6;
        font-size: 18px;
        cursor: pointer;
    }

    .modal-body {
        padding: 22px;
    }

    .modal-machine-info {
        display: flex;
        align-items: center;
        gap: 12px;

        padding: 13px;
        margin-bottom: 20px;

        background: #edf3fc;
        border-radius: 9px;
        color: #315b99;
    }

    .modal-machine-info>i {
        font-size: 19px;
    }

    .modal-machine-info div {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .modal-machine-info span {
        font-size: 10px;
        color: #8195b0;
    }

    .modal-machine-info strong {
        font-size: 13px;
    }

    .machine-modal label {
        display: block;
        margin-bottom: 9px;
        color: #344c69;
        font-size: 11px;
        font-weight: 700;
    }

    .machine-modal label span {
        color: #d74646;
    }

    .machine-modal textarea {
        width: 100%;
        padding: 12px;
        resize: vertical;
        font-size: 12px;
        line-height: 1.6;
    }

    .machine-modal textarea::placeholder {
        color: #a5b1c0;
    }

    .modal-body>small {
        display: block;
        margin-top: 7px;
        color: #9aa9bc;
        font-size: 10px;
    }

    .complete-warning {
        display: flex;
        gap: 9px;
        align-items: flex-start;

        margin-top: 15px;
        padding: 12px;

        background: #f0f5fc;
        color: #53749f;

        border-radius: 8px;
        font-size: 10px;
        line-height: 1.6;
    }

    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 9px;

        padding: 17px 22px;

        border-top: 1px solid #edf1f6;
    }


    /* ========================================
   RESPONSIVE
======================================== */

    @media(max-width: 1200px) {

        .machine-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .machine-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media(max-width: 700px) {

        .machine-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .machine-header h1 {
            font-size: 23px;
        }

        .machine-stat-grid,
        .machine-grid {
            grid-template-columns: 1fr;
        }

        .machine-panel {
            padding: 15px;
        }

        .machine-filter {
            align-items: stretch;
            flex-direction: column;
        }

        .machine-filter select,
        .machine-filter button,
        .machine-filter a {
            width: 100%;
        }

        .filter-search {
            flex: auto;
        }

        .panel-heading {
            align-items: flex-start;
        }

    }
</style>

@endpush


@push('scripts')

<script>
    /* ========================================
   MODAL LAPOR KENDALA
======================================== */

    function openReportModal(button) {

        const modal = document.getElementById('reportModal');
        const form = document.getElementById('reportForm');

        form.action = button.dataset.action;

        document.getElementById('reportMachineName').textContent =
            button.dataset.machine;

        document.getElementById('problem_description').value = '';

        modal.classList.add('show');

    }


    /* ========================================
       MODAL SELESAIKAN PERBAIKAN
    ======================================== */

    function openCompleteModal(button) {

        const modal = document.getElementById('completeModal');
        const form = document.getElementById('completeForm');

        form.action = button.dataset.action;

        document.getElementById('completeMachineName').textContent =
            button.dataset.machine;

        document.getElementById('maintenance_notes').value = '';

        modal.classList.add('show');

    }


    /* ========================================
       TUTUP MODAL
    ======================================== */

    function closeMachineModal(id) {

        document.getElementById(id).classList.remove('show');

    }


    /* ========================================
       KLIK DI LUAR MODAL
    ======================================== */

    document.querySelectorAll('.machine-modal').forEach(modal => {

        modal.addEventListener('click', function(event) {

            if (event.target === modal) {
                modal.classList.remove('show');
            }

        });

    });


    /* ========================================
       TOMBOL ESCAPE
    ======================================== */

    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape') {

            document.querySelectorAll('.machine-modal.show')
                .forEach(modal => {
                    modal.classList.remove('show');
                });

        }

    });
</script>

@endpush