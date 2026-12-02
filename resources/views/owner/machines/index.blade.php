@extends('owner.layout.app')

@section('title', 'Manajemen Mesin')

@push('styles')
<style>
    .machine-page {
        width: 100%;
        max-width: 100%;
        color: #24364f;
    }

    .machine-heading {
        margin-bottom: 22px;
    }

    .machine-heading h1 {
        font-size: 28px;
        font-weight: 800;
        margin: 0 0 7px;
        color: #1d3557;
    }

    .machine-heading p {
        margin: 0;
        font-size: 13px;
        color: #71839d;
    }

    /* STATISTIK */

    .machine-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .machine-stat {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 14px;
        padding: 19px;
        min-width: 0;
    }

    .machine-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .machine-stat-label {
        font-size: 13px;
        color: #71839d;
    }

    .machine-stat-icon {
        width: 40px;
        height: 40px;
        display: grid;
        place-items: center;
        border-radius: 11px;
        background: #edf4ff;
        color: #315b99;
        font-size: 17px;
    }

    .machine-stat-number {
        margin-top: 13px;
        font-size: 27px;
        font-weight: 800;
        color: #1d3557;
    }

    .machine-stat-desc {
        margin-top: 5px;
        font-size: 11px;
        color: #91a0b5;
    }

    /* CARD TABEL */

    .machine-card {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 15px;
        overflow: hidden;
    }

    /* TOOLBAR */

    .machine-toolbar {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        padding: 16px;
        border-bottom: 1px solid #edf0f5;
    }

    .machine-search-form {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
        min-width: 0;
        flex-wrap: wrap;
    }

    .machine-input,
    .machine-select {
        height: 43px;
        border: 1px solid #dce5f1;
        border-radius: 9px;
        padding: 0 13px;
        background: white;
        color: #24364f;
        font-family: inherit;
        font-size: 12px;
        outline: none;
    }

    .machine-input:focus,
    .machine-select:focus {
        border-color: #315b99;
        box-shadow: 0 0 0 3px rgba(49, 91, 153, .08);
    }

    .machine-search {
        width: 260px;
        max-width: 100%;
    }

    .machine-filter {
        width: 155px;
        flex: 0 0 155px;
    }

    .machine-button {
        height: 43px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0 16px;
        border: 1px solid #dce5f1;
        border-radius: 9px;
        background: white;
        color: #315b99;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: .2s;
    }

    .machine-button:hover {
        background: #f0f5fc;
    }

    .machine-button-primary {
        background: #315b99;
        color: white;
        border-color: #315b99;
        flex-shrink: 0;
    }

    .machine-button-primary:hover {
        background: #244879;
        color: white;
    }

    /* TABEL */

    .machine-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .machine-table {
        width: 100%;
        min-width: 760px;
        border-collapse: collapse;
        text-align: left;
    }

    .machine-table th {
        padding: 15px 16px;
        background: #f6f8fb;
        color: #536780;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        border-bottom: 1px solid #e8edf4;
    }

    .machine-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #edf0f5;
        font-size: 12px;
        vertical-align: middle;
    }

    .machine-table tbody tr:hover {
        background: #fafcff;
    }

    .machine-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .machine-code {
        font-weight: 700;
        color: #1d3557;
    }

    .machine-subtext {
        display: block;
        margin-top: 4px;
        font-size: 10px;
        color: #91a0b5;
    }

    .machine-type {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        background: #eaf1ff;
        color: #315b99;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .machine-capacity {
        font-weight: 600;
        white-space: nowrap;
    }

    /* STATUS */

    .machine-status {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-available {
        background: #dcfce7;
        color: #00864b;
    }

    .status-in_use {
        background: #dbeafe;
        color: #2563a8;
    }

    .status-maintenance {
        background: #fff3d6;
        color: #a56800;
    }

    .status-broken {
        background: #feecec;
        color: #dc2626;
    }

    /* AKSI */

    .machine-action-group {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .machine-action {
        width: 37px;
        height: 37px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #dce5f1;
        border-radius: 8px;
        background: white;
        color: #315b99;
        cursor: pointer;
        font-size: 12px;
        transition: .2s;
    }

    .machine-action:hover {
        background: #edf4ff;
    }

    .machine-action-delete {
        color: #dc3545;
    }

    .machine-action-delete:hover {
        background: #fff0f0;
    }

    .machine-action-form {
        display: inline-flex;
    }

    .machine-empty {
        text-align: center;
        padding: 45px 20px !important;
        color: #91a0b5;
    }

    .machine-empty i {
        display: block;
        font-size: 32px;
        margin-bottom: 12px;
    }

    .machine-pagination {
        padding: 15px 17px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        border-top: 1px solid #edf0f5;
        font-size: 11px;
        color: #71839d;
    }

    .machine-pagination nav {
        display: flex;
        justify-content: flex-end;
    }

    .machine-pagination nav p {
        display: none;
    }

    .machine-pagination nav span,
    .machine-pagination nav a {
        font-size: 11px !important;
    }

    /* MODAL */

    .machine-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1000;
        background: rgba(20, 35, 55, .48);
        align-items: center;
        justify-content: center;
        padding: 18px;
    }

    .machine-modal.show {
        display: flex;
    }

    .machine-modal-box {
        width: 100%;
        max-width: 520px;
        max-height: 90vh;
        overflow-y: auto;
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .15);
    }

    .machine-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 22px;
    }

    .machine-modal-header h2 {
        margin: 0;
        color: #1d3557;
        font-size: 21px;
        font-weight: 800;
    }

    .machine-modal-header p {
        margin: 6px 0 0;
        font-size: 12px;
        color: #91a0b5;
    }

    .machine-modal-close {
        border: 0;
        background: transparent;
        color: #91a0b5;
        font-size: 22px;
        cursor: pointer;
    }

    .machine-form-group {
        margin-bottom: 16px;
    }

    .machine-form-group label {
        display: block;
        margin-bottom: 8px;
        color: #536780;
        font-size: 12px;
        font-weight: 700;
    }

    .machine-form-group input,
    .machine-form-group select {
        width: 100%;
        height: 44px;
        border: 1px solid #dce5f1;
        border-radius: 9px;
        padding: 0 13px;
        outline: none;
        color: #24364f;
        font-family: inherit;
        font-size: 12px;
        background: white;
    }

    .machine-form-group input:focus,
    .machine-form-group select:focus {
        border-color: #315b99;
    }

    .machine-form-help {
        margin-top: 6px;
        font-size: 10px;
        color: #91a0b5;
    }

    .machine-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        margin-top: 23px;
    }

    .machine-validation {
        padding: 12px 15px;
        margin-bottom: 18px;
        background: #fff1f1;
        border: 1px solid #fecaca;
        border-radius: 9px;
        color: #b42318;
        font-size: 12px;
    }


    /* LAPORAN KENDALA / PERAWATAN MESIN */
    .maintenance-section{margin-top:20px;background:#fff;border:1px solid #e1e8f1;border-radius:15px;overflow:hidden}
    .maintenance-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:17px;border-bottom:1px solid #edf0f5}
    .maintenance-heading h2{margin:0;color:#1d3557;font-size:15px;font-weight:800}
    .maintenance-heading p{margin:5px 0 0;color:#91a0b5;font-size:10px}
    .maintenance-count{display:inline-flex;padding:6px 10px;border-radius:20px;background:#fff3d6;color:#9a6700;font-size:10px;font-weight:800}
    .maintenance-table-wrap{overflow-x:auto}
    .maintenance-table{width:100%;min-width:760px;border-collapse:collapse}
    .maintenance-table th{padding:13px 15px;background:#f6f8fb;color:#536780;font-size:10px;text-align:left;white-space:nowrap}
    .maintenance-table td{padding:13px 15px;border-bottom:1px solid #edf0f5;color:#344861;font-size:11px;vertical-align:top}
    .maintenance-table tr:last-child td{border-bottom:0}
    .maintenance-status{display:inline-flex;padding:5px 9px;border-radius:20px;background:#fff3d6;color:#996300;font-size:9px;font-weight:800;white-space:nowrap}
    .maintenance-status.completed{background:#dcfce7;color:#087c47}
    .maintenance-action{border:0;border-radius:7px;padding:8px 10px;background:#315b99;color:#fff;font-size:10px;font-weight:700;cursor:pointer}
    .maintenance-note{width:160px;max-width:100%;border:1px solid #dce5f1;border-radius:7px;padding:7px 8px;font:inherit;font-size:10px;margin-bottom:6px}
    .maintenance-empty{text-align:center;padding:32px!important;color:#91a0b5}
    .maintenance-pagination{padding:13px 16px;border-top:1px solid #edf0f5;font-size:10px}.maintenance-pagination nav p{display:none}
    .maintenance-pagination nav span,.maintenance-pagination nav a{font-size:10px!important}

    /* RESPONSIVE */

    @media(max-width: 1050px) {
        .machine-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 700px) {
        .machine-heading h1 {
            font-size: 23px;
        }

        .machine-stats {
            gap: 10px;
        }

        .machine-stat {
            padding: 14px;
        }

        .machine-toolbar {
            align-items: stretch;
        }

        .machine-search-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            width: 100%;
        }

        .machine-search {
            grid-column: 1 / -1;
            width: 100%;
        }

        .machine-filter {
            width: 100%;
            min-width: 0;
        }

        .machine-search-form .machine-button {
            grid-column: 1 / -1;
            justify-self: start;
        }

        .machine-toolbar>.machine-button {
            width: 100%;
        }

        .machine-modal-box {
            padding: 20px;
        }
    }

    @media(max-width: 380px) {
        .machine-stats {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="machine-page">

    {{-- JUDUL --}}
    <div class="machine-heading">
        <h1>Manajemen Mesin</h1>
        <p>Kelola mesin cuci, pengering, dan status operasional Laundry Station.</p>
    </div>

    {{-- VALIDASI ERROR --}}
    @if($errors->any())
    <div class="machine-validation">
        <strong>Data belum berhasil disimpan.</strong>
        <ul style="margin:8px 0 0;padding-left:18px;">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- STATISTIK --}}
    <div class="machine-stats">

        <div class="machine-stat">
            <div class="machine-stat-top">
                <span class="machine-stat-label">Total Mesin</span>
                <div class="machine-stat-icon">
                    <i class="fa-solid fa-gears"></i>
                </div>
            </div>
            <div class="machine-stat-number">{{ $totalMachines }}</div>
            <div class="machine-stat-desc">Seluruh mesin terdaftar</div>
        </div>

        <div class="machine-stat">
            <div class="machine-stat-top">
                <span class="machine-stat-label">Mesin Cuci</span>
                <div class="machine-stat-icon">
                    <i class="fa-solid fa-soap"></i>
                </div>
            </div>
            <div class="machine-stat-number">{{ $washerCount }}</div>
            <div class="machine-stat-desc">Mesin laundry washer</div>
        </div>

        <div class="machine-stat">
            <div class="machine-stat-top">
                <span class="machine-stat-label">Mesin Pengering</span>
                <div class="machine-stat-icon">
                    <i class="fa-solid fa-wind"></i>
                </div>
            </div>
            <div class="machine-stat-number">{{ $dryerCount }}</div>
            <div class="machine-stat-desc">Mesin laundry dryer</div>
        </div>

        <div class="machine-stat">
            <div class="machine-stat-top">
                <span class="machine-stat-label">Mesin Tersedia</span>
                <div class="machine-stat-icon"
                    style="background:#dcfce7;color:#00964e;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="machine-stat-number" style="color:#00964e;">
                {{ $availableCount }}
            </div>
            <div class="machine-stat-desc">
                {{ $inUseCount }} digunakan ·
                {{ $maintenanceCount }} perawatan ·
                {{ $brokenCount }} rusak
            </div>
        </div>

    </div>

    {{-- DAFTAR MESIN --}}
    <div class="machine-card">

        {{-- TOOLBAR --}}
        <div class="machine-toolbar">

            <form action="{{ route('owner.machines.index') }}"
                method="GET"
                class="machine-search-form">

                <input
                    type="text"
                    name="search"
                    class="machine-input machine-search"
                    placeholder="Cari kode mesin..."
                    value="{{ request('search') }}">

                <select name="type" class="machine-input machine-select machine-filter">
                    <option value="">Semua Jenis</option>
                    <option value="washer" {{ request('type') == 'washer' ? 'selected' : '' }}>
                        Mesin Cuci
                    </option>
                    <option value="dryer" {{ request('type') == 'dryer' ? 'selected' : '' }}>
                        Pengering
                    </option>
                </select>

                <select name="status" class="machine-input machine-select machine-filter">
                    <option value="">Semua Status</option>
                    <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>
                        Tersedia
                    </option>
                    <option value="in_use" {{ request('status') == 'in_use' ? 'selected' : '' }}>
                        Digunakan
                    </option>
                    <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>
                        Perawatan
                    </option>
                    <option value="broken" {{ request('status') == 'broken' ? 'selected' : '' }}>
                        Rusak
                    </option>
                </select>

                <button type="submit" class="machine-button">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari
                </button>

            </form>

            <button type="button"
                class="machine-button machine-button-primary"
                onclick="openMachineCreate()">
                <i class="fa-solid fa-plus"></i>
                Tambah Mesin
            </button>

        </div>

        {{-- TABEL --}}
        <div class="machine-table-wrapper">

            <table class="machine-table">

                <thead>
                    <tr>
                        <th>Mesin</th>
                        <th>Jenis Mesin</th>
                        <th>Kapasitas</th>
                        <th>Status</th>
                        <th>Riwayat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($machines as $machine)

                    <tr>

                        <td>
                            <span class="machine-code">
                                {{ $machine->machine_code }}
                            </span>
                            <span class="machine-subtext">
                                ID Mesin #{{ $machine->id }}
                            </span>
                        </td>

                        <td>
                            @if($machine->type === 'washer')
                            <span class="machine-type">
                                <i class="fa-solid fa-soap"></i>
                                Mesin Cuci
                            </span>
                            @else
                            <span class="machine-type">
                                <i class="fa-solid fa-wind"></i>
                                Pengering
                            </span>
                            @endif
                        </td>

                        <td>
                            <span class="machine-capacity">
                                {{ rtrim(rtrim(number_format((float)$machine->capacity, 2, '.', ''), '0'), '.') }}
                                Kg
                            </span>
                        </td>

                        <td>
                            @php
                            $statusLabels = [
                            'available' => 'Tersedia',
                            'in_use' => 'Digunakan',
                            'maintenance' => 'Perawatan',
                            'broken' => 'Rusak',
                            ];
                            @endphp

                            <span class="machine-status status-{{ $machine->status }}">
                                {{ $statusLabels[$machine->status] ?? $machine->status }}
                            </span>
                        </td>

                        <td>
                            <span style="font-size:11px;color:#536780;">
                                {{ $machine->usages_count }} penggunaan
                            </span>
                            <span class="machine-subtext">
                                {{ $machine->maintenances_count }} perawatan
                            </span>
                        </td>

                        <td>
                            <div class="machine-action-group">

                                {{-- EDIT --}}
                                <button type="button"
                                    class="machine-action"
                                    title="Edit Mesin"
                                    onclick="openMachineEdit(this)"
                                    data-url="{{ route('owner.machines.update', $machine->id) }}"
                                    data-code="{{ $machine->machine_code }}"
                                    data-type="{{ $machine->type }}"
                                    data-capacity="{{ $machine->capacity }}"
                                    data-status="{{ $machine->status }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                {{-- UBAH STATUS --}}
                                <button type="button"
                                    class="machine-action"
                                    title="Ubah Status"
                                    onclick="openMachineStatus(this)"
                                    data-url="{{ route('owner.machines.status', $machine->id) }}"
                                    data-code="{{ $machine->machine_code }}"
                                    data-status="{{ $machine->status }}">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                </button>

                                {{-- HAPUS --}}
                                <form action="{{ route('owner.machines.destroy', $machine->id) }}"
                                    method="POST"
                                    class="machine-action-form"
                                    onsubmit="return confirm('Yakin ingin menghapus mesin {{ $machine->machine_code }}?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="machine-action machine-action-delete"
                                        title="Hapus Mesin">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="6" class="machine-empty">
                            <i class="fa-solid fa-gears"></i>
                            Belum ada data mesin.
                            <br>
                            Tambahkan mesin untuk mulai mengelola operasional.
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="machine-pagination">

            <span>
                Menampilkan
                {{ $machines->firstItem() ?? 0 }}–{{ $machines->lastItem() ?? 0 }}
                dari {{ $machines->total() }} mesin
            </span>

            {{ $machines->links() }}

        </div>

    </div>

    {{-- LAPORAN KENDALA MENJADI SATU DENGAN MENU MESIN --}}
    <section class="maintenance-section">
        <div class="maintenance-heading">
            <div>
                <h2><i class="fa-solid fa-screwdriver-wrench" style="color:#315b99;margin-right:6px"></i> Laporan Kendala & Perawatan Mesin</h2>
                <p>Laporan kerusakan dari pegawai muncul di sini. Mesin berstatus perawatan tidak akan dipakai oleh alokasi antrean otomatis.</p>
            </div>
            <span class="maintenance-count">{{ $activeMaintenanceReports }} laporan aktif</span>
        </div>
        <div class="maintenance-table-wrap">
            <table class="maintenance-table">
                <thead><tr><th>Mesin</th><th>Pelapor</th><th>Keluhan</th><th>Tanggal Laporan</th><th>Status</th><th>Aksi Owner</th></tr></thead>
                <tbody>
                    @forelse($maintenanceReports as $report)
                    <tr>
                        <td><strong>{{ $report->machine?->machine_code ?? 'Mesin dihapus' }}</strong><br><small style="color:#91a0b5">{{ $report->machine?->type === 'washer' ? 'Mesin Cuci' : 'Mesin Pengering' }}</small></td>
                        <td>{{ $report->reporter?->name ?? 'Pegawai' }}</td>
                        <td style="max-width:300px;white-space:normal">{{ $report->problem_description }}@if($report->notes)<small style="display:block;margin-top:5px;color:#8191a7">Catatan: {{ $report->notes }}</small>@endif</td>
                        <td style="white-space:nowrap">{{ optional($report->started_at)->format('d/m/Y H:i') }}</td>
                        <td><span class="maintenance-status {{ $report->status === 'completed' ? 'completed' : '' }}">{{ $report->status === 'completed' ? 'Selesai' : 'Menunggu perbaikan' }}</span><small style="display:block;margin-top:5px;color:#91a0b5">Status mesin: {{ ucfirst(str_replace('_',' ', $report->machine?->status ?? '-')) }}</small></td>
                        <td>
                            @if($report->status === 'ongoing')
                            <form method="POST" action="{{ route('owner.machines.maintenance.complete', $report) }}" onsubmit="return confirm('Tandai perbaikan mesin ini sudah selesai dan aktifkan kembali mesin bila tidak ada kendala lain?')">
                                @csrf @method('PATCH')
                                <input class="maintenance-note" type="text" name="notes" maxlength="2000" placeholder="Catatan perbaikan (opsional)">
                                <button class="maintenance-action" type="submit"><i class="fa-solid fa-check"></i> Perbaikan Selesai</button>
                            </form>
                            @else
                            <span style="font-size:10px;color:#8191a7">{{ optional($report->completed_at)->format('d/m/Y H:i') }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="maintenance-empty"><i class="fa-solid fa-circle-check" style="display:block;font-size:25px;margin-bottom:8px"></i>Belum ada laporan kendala mesin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="maintenance-pagination">{{ $maintenanceReports->links() }}</div>
    </section>

</div>


{{-- ==========================================
     MODAL TAMBAH MESIN
========================================== --}}

<div class="machine-modal" id="machineCreateModal">

    <div class="machine-modal-box">

        <div class="machine-modal-header">
            <div>
                <h2>Tambah Mesin</h2>
                <p>Lengkapi informasi mesin baru.</p>
            </div>

            <button type="button"
                class="machine-modal-close"
                onclick="closeMachineModal('machineCreateModal')">
                &times;
            </button>
        </div>

        <form action="{{ route('owner.machines.store') }}" method="POST">
            @csrf

            <div class="machine-form-group">
                <label>Kode Mesin *</label>
                <input type="text"
                    name="machine_code"
                    placeholder="Contoh: WC-05"
                    maxlength="30"
                    required>
            </div>

            <div class="machine-form-group">
                <label>Jenis Mesin *</label>
                <select name="type" required>
                    <option value="">Pilih jenis mesin</option>
                    <option value="washer">Mesin Cuci</option>
                    <option value="dryer">Mesin Pengering</option>
                </select>
            </div>

            <div class="machine-form-group">
                <label>Kapasitas (Kg) *</label>
                <input type="number"
                    name="capacity"
                    min="0.1"
                    max="999.99"
                    step="0.01"
                    value="8"
                    required>
            </div>

            <div class="machine-form-group">
                <label>Status Mesin *</label>
                <select name="status" required>
                    <option value="available">Tersedia</option>
                    <option value="in_use">Digunakan</option>
                    <option value="maintenance">Perawatan</option>
                    <option value="broken">Rusak</option>
                </select>
            </div>

            <div class="machine-modal-footer">

                <button type="button"
                    class="machine-button"
                    onclick="closeMachineModal('machineCreateModal')">
                    Batal
                </button>

                <button type="submit"
                    class="machine-button machine-button-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Mesin
                </button>

            </div>

        </form>

    </div>

</div>


{{-- ==========================================
     MODAL EDIT MESIN
========================================== --}}

<div class="machine-modal" id="machineEditModal">

    <div class="machine-modal-box">

        <div class="machine-modal-header">
            <div>
                <h2>Edit Mesin</h2>
                <p>Perbarui informasi mesin.</p>
            </div>

            <button type="button"
                class="machine-modal-close"
                onclick="closeMachineModal('machineEditModal')">
                &times;
            </button>
        </div>

        <form id="machineEditForm" method="POST">
            @csrf
            @method('PUT')

            <div class="machine-form-group">
                <label>Kode Mesin *</label>
                <input type="text"
                    name="machine_code"
                    id="editMachineCode"
                    maxlength="30"
                    required>
            </div>

            <div class="machine-form-group">
                <label>Jenis Mesin *</label>
                <select name="type" id="editMachineType" required>
                    <option value="washer">Mesin Cuci</option>
                    <option value="dryer">Mesin Pengering</option>
                </select>
            </div>

            <div class="machine-form-group">
                <label>Kapasitas (Kg) *</label>
                <input type="number"
                    name="capacity"
                    id="editMachineCapacity"
                    min="0.1"
                    max="999.99"
                    step="0.01"
                    required>
            </div>

            <div class="machine-form-group">
                <label>Status Mesin *</label>
                <select name="status" id="editMachineStatus" required>
                    <option value="available">Tersedia</option>
                    <option value="in_use">Digunakan</option>
                    <option value="maintenance">Perawatan</option>
                    <option value="broken">Rusak</option>
                </select>
            </div>

            <div class="machine-modal-footer">

                <button type="button"
                    class="machine-button"
                    onclick="closeMachineModal('machineEditModal')">
                    Batal
                </button>

                <button type="submit"
                    class="machine-button machine-button-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>


{{-- ==========================================
     MODAL UBAH STATUS
========================================== --}}

<div class="machine-modal" id="machineStatusModal">

    <div class="machine-modal-box">

        <div class="machine-modal-header">
            <div>
                <h2>Ubah Status Mesin</h2>
                <p id="statusMachineDescription">Perbarui status operasional mesin.</p>
            </div>

            <button type="button"
                class="machine-modal-close"
                onclick="closeMachineModal('machineStatusModal')">
                &times;
            </button>
        </div>

        <form id="machineStatusForm" method="POST">
            @csrf
            @method('PATCH')

            <div class="machine-form-group">
                <label>Status Mesin *</label>

                <select name="status" id="changeMachineStatus" required>
                    <option value="available">Tersedia</option>
                    <option value="in_use">Digunakan</option>
                    <option value="maintenance">Perawatan</option>
                    <option value="broken">Rusak</option>
                </select>
            </div>

            <div class="machine-modal-footer">

                <button type="button"
                    class="machine-button"
                    onclick="closeMachineModal('machineStatusModal')">
                    Batal
                </button>

                <button type="submit"
                    class="machine-button machine-button-primary">
                    <i class="fa-solid fa-check"></i>
                    Simpan Status
                </button>

            </div>

        </form>

    </div>

</div>

@endsection


@push('scripts')
<script>
    // ==========================================
    // BUKA DAN TUTUP MODAL
    // ==========================================

    function closeMachineModal(id) {
        document.getElementById(id).classList.remove('show');
    }

    document.querySelectorAll('.machine-modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.machine-modal').forEach(modal => {
                modal.classList.remove('show');
            });
        }
    });

    // ==========================================
    // TAMBAH MESIN
    // ==========================================

    function openMachineCreate() {
        document.getElementById('machineCreateModal').classList.add('show');
    }

    // ==========================================
    // EDIT MESIN
    // ==========================================

    function openMachineEdit(button) {
        const form = document.getElementById('machineEditForm');

        form.action = button.dataset.url;

        document.getElementById('editMachineCode').value =
            button.dataset.code;

        document.getElementById('editMachineType').value =
            button.dataset.type;

        document.getElementById('editMachineCapacity').value =
            button.dataset.capacity;

        document.getElementById('editMachineStatus').value =
            button.dataset.status;

        document.getElementById('machineEditModal').classList.add('show');
    }

    // ==========================================
    // UBAH STATUS
    // ==========================================

    function openMachineStatus(button) {
        const form = document.getElementById('machineStatusForm');

        form.action = button.dataset.url;

        document.getElementById('changeMachineStatus').value =
            button.dataset.status;

        document.getElementById('statusMachineDescription').textContent =
            'Ubah status operasional mesin ' + button.dataset.code + '.';

        document.getElementById('machineStatusModal').classList.add('show');
    }
</script>
@endpush