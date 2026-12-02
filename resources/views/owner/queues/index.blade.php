@extends('owner.layout.app')

@section('title', 'Manajemen Antrean')

@push('styles')
<style>
    .queue-page {
        color: #24364f;
    }

    .queue-heading h1 {
        font-size: 25px;
        font-weight: 800;
        margin: 0 0 7px;
    }

    .queue-heading p {
        color: #8192aa;
        font-size: 13px;
        margin: 0 0 22px;
    }

    .queue-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .queue-stat {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 13px;
        padding: 19px;
    }

    .queue-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #71839d;
        font-size: 12px;
    }

    .queue-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: #edf4ff;
        color: #315b99;
        display: grid;
        place-items: center;
    }

    .queue-stat h2 {
        font-size: 27px;
        margin: 12px 0 4px;
        color: #1d3557;
    }

    .queue-stat small {
        font-size: 11px;
        color: #91a0b5;
    }

    .queue-card {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 13px;
        overflow: hidden;
    }

    .queue-toolbar {
        display: grid;
        grid-template-columns: minmax(180px, 1fr) 150px 150px 145px auto;
        gap: 10px;
        align-items: center;
        padding: 16px;
        border-bottom: 1px solid #edf0f5;
    }

    .queue-control {
        height: 42px;
        width: 100%;
        min-width: 0;
        padding: 0 12px;
        border: 1px solid #dce5f1;
        border-radius: 8px;
        background: #fff;
        color: #334966;
        font-size: 12px;
        outline: none;
    }

    .queue-control:focus {
        border-color: #315b99;
    }

    .queue-search-button {
        height: 42px;
        padding: 0 15px;
        border: 1px solid #dce5f1;
        border-radius: 8px;
        background: white;
        color: #315b99;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    .queue-table-wrap {
        overflow-x: auto;
    }

    .queue-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
    }

    .queue-table th {
        background: #f6f8fc;
        color: #536780;
        padding: 14px;
        text-align: left;
        font-size: 11px;
        white-space: nowrap;
    }

    .queue-table td {
        padding: 14px;
        border-top: 1px solid #edf0f5;
        font-size: 12px;
        vertical-align: middle;
    }

    .queue-number {
        font-size: 15px;
        font-weight: 800;
        color: #315b99;
    }

    .queue-sub {
        display: block;
        margin-top: 4px;
        font-size: 10px;
        color: #91a0b5;
    }

    .queue-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .queue-waiting {
        background: #fff4db;
        color: #b7791f;
    }

    .queue-processing {
        background: #e8f1ff;
        color: #315b99;
    }

    .queue-completed {
        background: #dcfce7;
        color: #078447;
    }

    .queue-skipped {
        background: #feecec;
        color: #dc3545;
    }

    .queue-default {
        background: #edf0f5;
        color: #64748b;
    }

    .queue-footer {
        padding: 14px 17px;
        color: #8192aa;
        font-size: 11px;
    }

    @media(max-width: 1100px) {
        .queue-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .queue-toolbar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 560px) {
        .queue-stats {
            grid-template-columns: 1fr 1fr;
        }

        .queue-toolbar {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="queue-page">

    <div class="queue-heading">
        <h1>Manajemen Antrean</h1>
        <p>Kelola antrean laundry, pemrosesan mesin, dan status pengerjaan.</p>
    </div>

    {{-- STATISTIK --}}
    <div class="queue-stats">

        <div class="queue-stat">
            <div class="queue-stat-top">
                Total Antrean
                <div class="queue-stat-icon">
                    <i class="fa-solid fa-list-ol"></i>
                </div>
            </div>
            <h2>{{ $statistics['total'] }}</h2>
            <small>Antrean hari ini</small>
        </div>

        <div class="queue-stat">
            <div class="queue-stat-top">
                Menunggu
                <div class="queue-stat-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>
            <h2>{{ $statistics['waiting'] }}</h2>
            <small>Belum diproses</small>
        </div>

        <div class="queue-stat">
            <div class="queue-stat-top">
                Sedang Diproses
                <div class="queue-stat-icon">
                    <i class="fa-solid fa-spinner"></i>
                </div>
            </div>
            <h2>{{ $statistics['processing'] }}</h2>
            <small>Antrean dalam pengerjaan</small>
        </div>

        <div class="queue-stat">
            <div class="queue-stat-top">
                Selesai
                <div class="queue-stat-icon"
                    style="background:#dcfce7;color:#079447">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <h2>{{ $statistics['completed'] }}</h2>
            <small>Antrean selesai hari ini</small>
        </div>

    </div>

    {{-- TABEL ANTREAN --}}
    <div class="queue-card">

        <form action="{{ route('owner.queues.index') }}"
            method="GET"
            class="queue-toolbar">

            <input
                type="text"
                name="search"
                class="queue-control"
                placeholder="Cari nomor antrean atau pelanggan..."
                value="{{ request('search') }}">

            <select name="stage" class="queue-control">
                <option value="">Semua Tahap</option>
                <option value="washer"
                    {{ request('stage') == 'washer' ? 'selected' : '' }}>
                    Mesin Cuci
                </option>
                <option value="dryer"
                    {{ request('stage') == 'dryer' ? 'selected' : '' }}>
                    Pengering
                </option>
            </select>

            <select name="status" class="queue-control">
                <option value="">Semua Status</option>
                <option value="waiting"
                    {{ request('status') == 'waiting' ? 'selected' : '' }}>
                    Menunggu
                </option>
                <option value="in_progress"
                    {{ request('status') == 'in_progress' ? 'selected' : '' }}>
                    Diproses
                </option>
                <option value="completed"
                    {{ request('status') == 'completed' ? 'selected' : '' }}>
                    Selesai
                </option>
                <option value="skipped"
                    {{ request('status') == 'skipped' ? 'selected' : '' }}>
                    Dilewati
                </option>
            </select>

            <input
                type="date"
                name="date"
                class="queue-control"
                value="{{ $date }}">

            <button type="submit" class="queue-search-button">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

        </form>

        <div class="queue-table-wrap">

            <table class="queue-table">
                <thead>
                    <tr>
                        <th>Antrean</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Tahap</th>
                        <th>Mesin</th>
                        <th>Durasi</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($queues as $queue)

                    @php
                    $statusLabels = [
                    'waiting' => 'Menunggu',
                    'in_progress' => 'Diproses',
                    'completed' => 'Selesai',
                    'skipped' => 'Dilewati',
                    ];

                    $statusClasses = [
                    'waiting' => 'queue-waiting',
                    'in_progress' => 'queue-processing',
                    'completed' => 'queue-completed',
                    'skipped' => 'queue-skipped',
                    ];

                    $stageLabels = [
                    'washer' => 'Mesin Cuci',
                    'dryer' => 'Pengering',
                    ];

                    $status = $queue->status;
                    @endphp

                    <tr>

                        <td>
                            <span class="queue-number">
                                #{{ str_pad($queue->queue_number, 3, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="queue-sub">
                                {{ $queue->transaction->transaction_code ?? '-' }}
                            </span>
                        </td>

                        <td>
                            <strong>
                                {{ $queue->transaction->user->name ?? 'Pelanggan' }}
                            </strong>
                        </td>

                        <td>
                            {{ $queue->transaction->service->name ?? '-' }}
                        </td>

                        <td>
                            {{ $stageLabels[$queue->stage] ?? ucfirst($queue->stage) }}
                        </td>

                        <td>
                            {{ $queue->machine->machine_code ?? 'Belum dialokasikan' }}
                        </td>

                        <td>
                            {{ $queue->duration_minutes }} menit
                        </td>

                        <td>
                            <span class="queue-badge {{ $statusClasses[$status] ?? 'queue-default' }}">
                                {{ $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}
                            </span>
                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="7" style="text-align:center;padding:35px;color:#91a0b5;">
                            <i class="fa-solid fa-inbox"
                                style="font-size:25px;display:block;margin-bottom:10px;">
                            </i>
                            Belum ada antrean pada tanggal ini.
                        </td>
                    </tr>

                    @endforelse

                </tbody>
            </table>

        </div>

        <div class="queue-footer">
            {{ $queues->links() }}
        </div>

    </div>

</div>

@endsection