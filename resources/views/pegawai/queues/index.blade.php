@extends('pegawai.layout.app')

@section('title', 'Manajemen Antrean')

@push('styles')
<style>
    * {
        box-sizing: border-box;
    }

    .queue-page {
        color: #1e3554;
    }

    .queue-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 23px;
    }

    .queue-header h2 {
        font-size: 23px;
        font-weight: 800;
        margin: 0 0 7px;
    }

    .queue-header p {
        color: #8498b4;
        margin: 0;
        font-size: 12px;
    }

    .queue-date {
        background: #eaf1fc;
        color: #315b99;
        padding: 10px 14px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* STATISTIK */
    .queue-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 23px;
    }

    .queue-stat {
        background: white;
        border: 1px solid #e0e8f2;
        border-radius: 13px;
        padding: 19px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .queue-stat-label {
        font-size: 11px;
        color: #8498b4;
        margin-bottom: 10px;
    }

    .queue-stat-value {
        font-size: 25px;
        font-weight: 800;
        color: #183153;
    }

    .queue-stat-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 16px;
        flex-shrink: 0;
    }

    /* SECTION */
    .queue-section {
        background: white;
        border: 1px solid #e0e8f2;
        border-radius: 14px;
        padding: 21px;
        margin-bottom: 22px;
    }

    .queue-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
    }

    .queue-section-header h3 {
        font-size: 15px;
        font-weight: 750;
        margin: 0 0 5px;
    }

    .queue-section-header p {
        font-size: 11px;
        color: #8a9bb3;
        margin: 0;
    }

    /* MACHINE */
    .machine-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 13px;
    }

    .machine-card {
        min-width: 0;
        border: 1px solid #e3eaf3;
        border-radius: 11px;
        padding: 15px;
    }

    .machine-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 13px;
    }

    .machine-icon {
        width: 35px;
        height: 35px;
        background: #edf3fc;
        color: #315b99;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        flex-shrink: 0;
    }

    .machine-name {
        font-size: 13px;
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .machine-type {
        font-size: 10px;
        color: #8b9db5;
        margin-top: 4px;
    }

    .machine-capacity {
        font-size: 10px;
        color: #8799b0;
        margin-top: 10px;
    }

    .machine-queue-info {
        border-top: 1px solid #edf1f6;
        padding-top: 10px;
        margin-top: 11px;
        font-size: 10px;
        color: #7187a5;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    /* STATUS */
    .queue-status {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-available,
    .status-completed {
        background: #e5f8ed;
        color: #238653;
    }

    .status-waiting {
        background: #fff4df;
        color: #c18524;
    }

    .status-called {
        background: #eaf1fc;
        color: #315b99;
    }

    .status-reserved {
        background: #fff4df;
        color: #c18524;
    }

    .status-in_progress {
        background: #f0eaff;
        color: #8056c9;
    }

    .status-skipped,
    .status-maintenance,
    .status-broken {
        background: #fff0ed;
        color: #d45c49;
    }

    .status-unknown {
        background: #edf0f5;
        color: #65758b;
    }

    /* FILTER */
    .queue-filter {
        display: grid;
        grid-template-columns: 1.6fr 1fr 1fr 1fr auto;
        gap: 10px;
        margin-bottom: 20px;
    }

    .queue-filter input,
    .queue-filter select {
        width: 100%;
        min-width: 0;
        padding: 10px 12px;
        border: 1px solid #dce5f0;
        border-radius: 8px;
        background: white;
        color: #344b68;
        font-size: 11px;
        outline: none;
    }

    .queue-filter input:focus,
    .queue-filter select:focus {
        border-color: #315b99;
    }

    .queue-btn {
        border: none;
        border-radius: 8px;
        padding: 10px 15px;
        background: #315b99;
        color: white;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
    }

    .queue-btn:hover {
        background: #244878;
        color: white;
    }

    .queue-btn-light {
        background: #edf2f9;
        color: #526985;
    }

    .queue-btn-light:hover {
        background: #dfe8f4;
        color: #315b99;
    }

    .queue-filter-actions {
        display: flex;
        gap: 7px;
    }

    .queue-filter-actions .queue-btn {
        white-space: nowrap;
    }

    /* TABLE */
    .queue-table-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .queue-table {
        width: 100%;
        min-width: 950px;
        border-collapse: collapse;
    }

    .queue-table th {
        background: #f1f5fb;
        padding: 13px 12px;
        text-align: left;
        color: #7187a5;
        font-size: 9px;
        font-weight: 800;
        white-space: nowrap;
    }

    .queue-table td {
        padding: 15px 12px;
        border-bottom: 1px solid #edf1f6;
        font-size: 11px;
        vertical-align: middle;
    }

    .queue-table tbody tr:hover {
        background: #fafcff;
    }

    .queue-number {
        font-size: 15px;
        font-weight: 800;
        color: #315b99;
    }

    .queue-subtext {
        display: block;
        color: #8a9bb3;
        font-size: 10px;
        margin-top: 5px;
        line-height: 1.5;
    }

    .queue-customer {
        font-weight: 700;
        color: #29415f;
    }

    .queue-information {
        min-width: 165px;
        line-height: 1.6;
    }

    .queue-countdown {
        color: #c18524;
        font-weight: 700;
    }

    .empty-queue {
        text-align: center;
        padding: 65px 20px !important;
    }

    .empty-queue i {
        font-size: 36px;
        color: #a0b0c5;
        margin-bottom: 17px;
    }

    .empty-queue h4 {
        font-size: 13px;
        color: #526b8c;
        margin: 0 0 7px;
    }

    .empty-queue p {
        font-size: 11px;
        color: #91a2b9;
        margin: 0;
    }

    /* ALERT */
    .queue-alert {
        padding: 12px 15px;
        border-radius: 9px;
        font-size: 12px;
        margin-bottom: 17px;
    }

    .queue-success {
        background: #e6f7ed;
        color: #287c4d;
    }

    .queue-error {
        background: #fff0ed;
        color: #b94c3d;
    }

    /* PAGINATION */
    .queue-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: 20px;
        font-size: 11px;
        color: #8498b4;
    }

    /* RESPONSIVE */
    @media(max-width: 1100px) {
        .queue-stats {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .machine-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .queue-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 600px) {
        .queue-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .queue-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .queue-stat {
            padding: 13px;
        }

        .queue-stat-value {
            font-size: 21px;
        }

        .machine-grid {
            grid-template-columns: 1fr;
        }

        .queue-filter {
            grid-template-columns: 1fr;
        }

        .queue-filter-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .queue-section {
            padding: 14px;
        }

        .queue-section-header {
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .queue-pagination {
            align-items: flex-start;
            flex-direction: column;
        }

        .queue-pagination>div:last-child {
            max-width: 100%;
            overflow-x: auto;
        }
    }
</style>
@endpush


@section('content')

@php
/*
|--------------------------------------------------------------------------
| STATUS ANTREAN
|--------------------------------------------------------------------------
| waiting : Menunggu mesin tersedia.
| called : Mesin tersedia dan direservasi 5 menit.
| in_progress : Pegawai sudah mengonfirmasi, mesin digunakan.
| completed : Tahap penggunaan mesin selesai.
| skipped : Antrean dilewati.
|--------------------------------------------------------------------------
*/

$statusLabels = [
'waiting' => 'Menunggu',
'called' => 'Dipanggil',
'in_progress' => 'Sedang Diproses',
'completed' => 'Selesai',
'skipped' => 'Dilewati',
];
@endphp


<div class="queue-page">

    {{-- HEADER --}}
    <div class="queue-header">

        <div>
            <h2>Manajemen Antrean</h2>

            <p>
                Pantau antrean pelanggan Self Service / Coin
                dan penggunaan mesin secara otomatis.
            </p>
        </div>

        <div class="queue-date">
            <i class="fa-regular fa-calendar"></i>
            {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}
        </div>

    </div>


    {{-- NOTIFIKASI --}}
    @if(session('success'))
    <div class="queue-alert queue-success">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="queue-alert queue-error">

        <strong>Terjadi kesalahan:</strong>

        <ul style="margin:7px 0 0;padding-left:20px;">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>
    @endif


    {{-- STATISTIK --}}
    <div class="queue-stats">

        @foreach([
        [
        'label' => 'Total Antrean',
        'value' => $statistics['total'] ?? 0,
        'icon' => 'fa-list-ol',
        'style' => '',
        ],
        [
        'label' => 'Menunggu',
        'value' => $statistics['waiting'] ?? 0,
        'icon' => 'fa-clock',
        'style' => 'background:#fff4df;color:#c18524;',
        ],
        [
        'label' => 'Dipanggil',
        'value' => $statistics['called'] ?? 0,
        'icon' => 'fa-bullhorn',
        'style' => '',
        ],
        [
        'label' => 'Sedang Diproses',
        'value' => $statistics['processing'] ?? 0,
        'icon' => 'fa-gears',
        'style' => 'background:#f0eaff;color:#8056c9;',
        ],
        [
        'label' => 'Selesai',
        'value' => $statistics['completed'] ?? 0,
        'icon' => 'fa-check-double',
        'style' => 'background:#e5f8ed;color:#238653;',
        ],
        [
        'label' => 'Dilewati',
        'value' => $statistics['skipped'] ?? 0,
        'icon' => 'fa-forward',
        'style' => 'background:#fff0ed;color:#d45c49;',
        ],
        ] as $stat)

        <div class="queue-stat">

            <div>
                <div class="queue-stat-label">
                    {{ $stat['label'] }}
                </div>

                <div class="queue-stat-value">
                    {{ $stat['value'] }}
                </div>
            </div>

            <div class="queue-stat-icon"
                @if($stat['style']) style="{{ $stat['style'] }}" @endif>

                <i class="fa-solid {{ $stat['icon'] }}"></i>

            </div>

        </div>

        @endforeach

    </div>


    {{-- MONITORING MESIN --}}
    <section class="queue-section">

        <div class="queue-section-header">

            <div>
                <h3>
                    <i class="fa-solid fa-gears"></i>
                    Monitoring Mesin
                </h3>

                <p>
                    Pantau kondisi, penggunaan, dan ketersediaan mesin.
                </p>
            </div>

            <span class="queue-status status-available">
                {{ $machines->count() }} Mesin
            </span>

        </div>


        <div class="machine-grid">

            @forelse($machines as $machine)

            @php
            $machineStatus = strtolower(
            trim((string) $machine->status)
            );

            $machineTypeValue = strtolower(
            trim((string) $machine->type)
            );

            // Antrean yang sedang memegang reservasi
            // atau sedang menggunakan mesin.
            $activeQueue = $machine->queues
            ->whereIn('status', [
            'called',
            'in_progress',
            ])
            ->sortByDesc('id')
            ->first();

            // Penggunaan mesin aktif.
            $activeUsage = $machine->usages
            ->where('status', 'in_progress')
            ->sortByDesc('id')
            ->first();

            // Maintenance aktif.
            $activeMaintenance = $machine->maintenances
            ->where('status', 'ongoing')
            ->sortByDesc('id')
            ->first();

            // Kondisi mesin.
            $isBroken = in_array(
            $machineStatus,
            ['broken', 'rusak'],
            true
            );

            $isMaintenance = $activeMaintenance !== null
            || in_array(
            $machineStatus,
            ['maintenance', 'perawatan'],
            true
            );

            $isRunning = $activeUsage !== null
            || $activeQueue?->status === 'in_progress'
            || in_array(
            $machineStatus,
            ['in_use', 'running', 'digunakan'],
            true
            );

            $isReserved = $activeQueue?->status === 'called'
            || $machineStatus === 'reserved';

            // Status tampilan mesin.
            if ($isBroken) {
            $machineLabel = 'Rusak';
            $machineClass = 'status-broken';

            } elseif ($isMaintenance) {
            $machineLabel = 'Perawatan';
            $machineClass = 'status-maintenance';

            } elseif ($isRunning) {
            $machineLabel = 'Digunakan';
            $machineClass = 'status-in_progress';

            } elseif ($isReserved) {
            $machineLabel = 'Direservasi';
            $machineClass = 'status-reserved';

            } elseif (in_array(
            $machineStatus,
            ['available', 'tersedia', 'ready'],
            true
            )) {
            $machineLabel = 'Tersedia';
            $machineClass = 'status-available';

            } else {
            $machineLabel = $machineStatus !== ''
            ? ucfirst(str_replace('_', ' ', $machineStatus))
            : 'Tidak diketahui';

            $machineClass = 'status-unknown';
            }

            // Jenis mesin.
            if (in_array(
            $machineTypeValue,
            ['washer', 'cuci'],
            true
            )) {
            $machineType = 'Mesin Cuci';

            } elseif (in_array(
            $machineTypeValue,
            ['dryer', 'pengering'],
            true
            )) {
            $machineType = 'Mesin Pengering';

            } else {
            $machineType = ucfirst($machineTypeValue);
            }
            @endphp


            <div class="machine-card">

                <div class="machine-top">

                    <div class="machine-icon">

                        @if(in_array(
                        $machineTypeValue,
                        ['dryer', 'pengering'],
                        true
                        ))
                        <i class="fa-solid fa-wind"></i>
                        @else
                        <i class="fa-solid fa-soap"></i>
                        @endif

                    </div>

                    <span class="queue-status {{ $machineClass }}">
                        {{ $machineLabel }}
                    </span>

                </div>


                <div class="machine-name">
                    {{ $machine->machine_code }}
                </div>

                <div class="machine-type">
                    {{ $machineType }}
                </div>

                <div class="machine-capacity">
                    <i class="fa-solid fa-weight-hanging"></i>
                    Kapasitas
                    {{ number_format((float) $machine->capacity, 2) }} kg
                </div>


                {{-- INFORMASI MESIN --}}

                @if($isBroken)

                <div class="machine-queue-info">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Mesin tidak dapat digunakan karena mengalami kerusakan.
                </div>

                @elseif($activeMaintenance)

                <div class="machine-queue-info">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    Mesin sedang dalam proses perawatan.
                </div>

                @elseif($activeQueue)

                <div class="machine-queue-info">

                    <strong>Nomor Antrean:</strong>

                    #{{ str_pad(
                                $activeQueue->queue_number,
                                3,
                                '0',
                                STR_PAD_LEFT
                            ) }}

                    <br>

                    <strong>Pelanggan:</strong>

                    {{ $activeQueue->transaction?->user?->name ?? '-' }}

                    <br>

                    <strong>Tahap Mesin:</strong>

                    {{ $activeQueue->stage === 'washer'
                                ? 'Washer / Cuci'
                                : 'Dryer / Pengering' }}

                    <br>

                    <strong>Status Antrean:</strong>

                    {{ $statusLabels[$activeQueue->status]
                                ?? ucfirst(str_replace('_', ' ', $activeQueue->status)) }}


                    @if($activeQueue->status === 'called')

                    <br>

                    <span class="queue-subtext">
                        <i class="fa-solid fa-bullhorn"></i>
                        Mesin telah direservasi.
                        Menunggu konfirmasi pegawai untuk memulai penggunaan.
                    </span>

                    @if($activeQueue->confirmation_deadline_at)

                    <br>

                    <span class="queue-subtext queue-countdown"
                        data-deadline="{{ \Carbon\Carbon::parse($activeQueue->confirmation_deadline_at)->timestamp }}">
                    </span>

                    @endif

                    @elseif($activeQueue->status === 'in_progress')

                    <br>

                    <span class="queue-subtext">
                        <i class="fa-solid fa-gears"></i>
                        Pelanggan sedang menggunakan mesin.
                    </span>

                    @endif


                    @if($activeUsage?->started_at)

                    <br>

                    <strong>Mulai Penggunaan:</strong>

                    {{ \Carbon\Carbon::parse($activeUsage->started_at)->format('H:i') }}

                    @if($activeUsage->estimated_end_at)

                    <br>

                    <strong>Estimasi Selesai:</strong>

                    {{ \Carbon\Carbon::parse($activeUsage->estimated_end_at)->format('H:i') }}

                    @endif

                    @elseif($activeQueue->called_at)

                    <br>

                    <strong>Waktu Dipanggil:</strong>

                    {{ \Carbon\Carbon::parse($activeQueue->called_at)->format('H:i') }}

                    @endif

                </div>


                @elseif($activeUsage)

                <div class="machine-queue-info">

                    <i class="fa-solid fa-gears"></i>
                    Mesin sedang digunakan.

                    @if($activeUsage->started_at)

                    <br>

                    <strong>Mulai:</strong>

                    {{ \Carbon\Carbon::parse($activeUsage->started_at)->format('H:i') }}

                    @endif

                </div>


                @elseif($isReserved)

                <div class="machine-queue-info">

                    <i class="fa-solid fa-clock"></i>
                    Mesin sedang direservasi untuk antrean pelanggan.

                </div>


                @else

                <div class="machine-queue-info">

                    <i class="fa-solid fa-circle-check"></i>
                    Mesin siap menerima antrean.

                </div>

                @endif

            </div>


            @empty

            <div style="padding:20px;color:#8799b0;font-size:12px;">
                Belum ada mesin yang terdaftar.
            </div>

            @endforelse

        </div>

    </section>


    {{-- DAFTAR ANTREAN --}}
    <section class="queue-section">

        <div class="queue-section-header">

            <div>
                <h3>
                    <i class="fa-solid fa-list-ol"></i>
                    Daftar Antrean Pelanggan
                </h3>

                <p>
                    Pantau antrean, pemanggilan otomatis,
                    dan proses penggunaan mesin.
                </p>
            </div>

            <span class="queue-status status-called">
                {{ $queues->total() }} Antrean
            </span>

        </div>


        {{-- FILTER --}}
        <form action="{{ route('cashier.queues.index') }}"
            method="GET"
            class="queue-filter">

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nomor antrean, kode transaksi, pelanggan...">

            <input
                type="date"
                name="date"
                value="{{ $date }}">

            <select name="stage">

                <option value="">
                    Semua Tahap Mesin
                </option>

                <option value="washer"
                    @selected(request('stage')==='washer' )>
                    Washer / Cuci
                </option>

                <option value="dryer"
                    @selected(request('stage')==='dryer' )>
                    Dryer / Pengering
                </option>

            </select>


            <select name="status">

                <option value="">
                    Semua Status
                </option>

                @foreach($statusLabels as $value => $label)

                <option value="{{ $value }}"
                    @selected(request('status')===$value)>

                    {{ $label }}

                </option>

                @endforeach

            </select>


            <div class="queue-filter-actions">

                <button type="submit" class="queue-btn">

                    <i class="fa-solid fa-filter"></i>
                    Filter

                </button>

                <a href="{{ route('cashier.queues.index') }}"
                    class="queue-btn queue-btn-light">

                    Reset

                </a>

            </div>

        </form>


        {{-- TABEL ANTREAN --}}
        <div class="queue-table-wrapper">

            <table class="queue-table">

                <thead>

                    <tr>
                        <th>NOMOR ANTREAN</th>
                        <th>PELANGGAN</th>
                        <th>KODE TRANSAKSI</th>
                        <th>LAYANAN</th>
                        <th>TAHAP MESIN</th>
                        <th>MESIN</th>
                        <th>DURASI</th>
                        <th>STATUS</th>
                        <th>INFORMASI</th>
                        <th>AKSI</th>
                    </tr>

                </thead>


                <tbody>

                    @forelse($queues as $queue)

                    @php
                        $queueStatus = $queue->status;

                        $isInitialCoinPayment =
                            $queue->transaction?->status === 'pending' &&
                            $queue->transaction?->payment_status === 'unpaid';

                        $isPaidDryerContinuation =
                            $queue->stage === 'dryer' &&
                            $queue->transaction?->status === 'processing' &&
                            $queue->transaction?->payment_status === 'paid' &&
                            $queue->transaction?->queues
                                ->contains(fn ($relatedQueue) =>
                                    $relatedQueue->stage === 'washer' &&
                                    $relatedQueue->status === 'completed'
                                );

                    $statusClass = array_key_exists(
                    $queueStatus,
                    $statusLabels
                    )
                    ? 'status-' . $queueStatus
                    : 'status-unknown';

                    $stageLabel = $queue->stage === 'washer'
                    ? 'Washer / Cuci'
                    : (
                    $queue->stage === 'dryer'
                    ? 'Dryer / Pengering'
                    : ucfirst($queue->stage)
                    );
                    @endphp


                    <tr>

                        {{-- NOMOR ANTREAN --}}
                        <td>

                            <span class="queue-number">

                                #{{ str_pad(
                                        $queue->queue_number,
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ) }}

                            </span>

                            <span class="queue-subtext">

                                {{ \Carbon\Carbon::parse(
                                        $queue->queue_date
                                    )->format('d/m/Y') }}

                            </span>

                        </td>


                        {{-- PELANGGAN --}}
                        <td>

                            <span class="queue-customer">
                                {{ $queue->transaction?->user?->name ?? 'Pelanggan' }}
                            </span>

                            <span class="queue-subtext">
                                {{ $queue->transaction?->user?->phone ?? '-' }}
                            </span>

                        </td>


                        {{-- KODE TRANSAKSI --}}
                        <td>
                            {{ $queue->transaction?->transaction_code ?? '-' }}
                        </td>


                        {{-- LAYANAN --}}
                        <td>
                            {{ $queue->transaction?->service?->name ?? '-' }}
                        </td>


                        {{-- TAHAP MESIN --}}
                        <td>
                            {{ $stageLabel }}
                        </td>


                        {{-- MESIN --}}
                        <td>

                            @if($queue->machine)

                            <strong>
                                {{ $queue->machine->machine_code }}
                            </strong>

                            @else

                            <span class="queue-subtext">
                                Belum dialokasikan
                            </span>

                            @endif

                        </td>


                        {{-- DURASI --}}
                        <td>
                            {{ $queue->duration_minutes ?? 30 }} menit
                        </td>


                        {{-- STATUS --}}
                        <td>

                            <span class="queue-status {{ $statusClass }}">

                                {{ $statusLabels[$queueStatus]
                                        ?? ucfirst(str_replace('_', ' ', $queueStatus)) }}

                            </span>

                            @if($queue->called_at)

                            <span class="queue-subtext">

                                Dipanggil
                                {{ \Carbon\Carbon::parse($queue->called_at)->format('H:i') }}

                            </span>

                            @endif

                        </td>


                        {{-- INFORMASI --}}
                        <td>

                            <div class="queue-information">

                                {{-- WAITING --}}
                                @if($queueStatus === 'waiting')

                                <span class="queue-subtext">

                                    <i class="fa-regular fa-clock"></i>

                                    Menunggu mesin tersedia.

                                </span>


                                {{-- CALLED --}}
                                @elseif($queueStatus === 'called')

                                <span class="queue-subtext">

                                    <i class="fa-solid fa-bullhorn"></i>

                                    Mesin telah tersedia dan direservasi.

                                    Menunggu pegawai mengonfirmasi untuk memulai penggunaan mesin.

                                </span>

                                @if($queue->confirmation_deadline_at)

                                <span
                                    class="queue-subtext queue-countdown"
                                    data-deadline="{{ \Carbon\Carbon::parse($queue->confirmation_deadline_at)->timestamp }}">
                                </span>

                                @endif


                                {{-- IN PROGRESS --}}
                                @elseif($queueStatus === 'in_progress')

                                <span class="queue-subtext">

                                    <i class="fa-solid fa-gears"></i>

                                    Pelanggan sedang menggunakan mesin.

                                </span>

                                @if($queue->started_at)

                                <span class="queue-subtext">

                                    Mulai:
                                    {{ \Carbon\Carbon::parse($queue->started_at)->format('H:i') }}

                                </span>

                                @endif


                                {{-- COMPLETED --}}
                                @elseif($queueStatus === 'completed')

                                <span class="queue-subtext">

                                    <i class="fa-solid fa-check-double"></i>

                                    Penggunaan tahap mesin selesai.

                                </span>


                                {{-- SKIPPED --}}
                                @elseif($queueStatus === 'skipped')

                                <span class="queue-subtext">

                                    <i class="fa-solid fa-forward"></i>

                                    {{ $queue->skip_reason ?? 'Antrean dilewati.' }}

                                </span>

                                <span class="queue-subtext">

                                    Jika layanan Cuci Kering, sistem akan mengantrekan ulang tahap ini secara otomatis sesuai aturan.

                                    Layanan lainnya perlu melakukan antrean manual kembali.

                                </span>

                                @endif

                            </div>

                        </td>

                        {{-- AKSI --}}
                        <td>
                            @if ($queue->status === 'called' && $queue->machine)

                                <form
                                    action="{{ route('cashier.queues.confirm', $queue->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Mulai proses penggunaan mesin ini?')">

                                    @csrf

                                    <button type="submit" class="queue-btn"
                                        style="background:#16a34a;">
                                        <i class="fa-solid fa-play"></i>
                                        Konfirmasi &amp; Mulai
                                    </button>
                                </form>

                            @elseif ($queue->status === 'in_progress')

                                <span style="color:#2563eb;font-weight:600;">
                                    Sedang Diproses
                                </span>

                            @elseif ($queue->status === 'completed')

                                <span style="color:#16a34a;font-weight:600;">
                                    Selesai
                                </span>

                            @else
                                <span class="queue-subtext">-</span>
                            @endif
                        </td>

                    </tr>


                    @empty

                    <tr>

                        <td colspan="10" class="empty-queue">

                            <i class="fa-solid fa-list-ol"></i>

                            <h4>Belum Ada Antrean</h4>

                            <p>
                                Belum ada antrean pelanggan
                                pada tanggal yang dipilih.
                            </p>

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- PAGINATION --}}
        <div class="queue-pagination">

            <div>

                Menampilkan

                {{ $queues->firstItem() ?? 0 }}

                -

                {{ $queues->lastItem() ?? 0 }}

                dari

                {{ $queues->total() }}

                antrean

            </div>

            <div>

                {{ $queues->appends(
                    request()->except('page')
                )->links() }}

            </div>

        </div>

    </section>

</div>

@endsection


{{-- COUNTDOWN DAN AUTO REFRESH --}}
@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {

        /*
        |--------------------------------------------------------------------------
        | COUNTDOWN RESERVASI 5 MENIT
        |--------------------------------------------------------------------------
        | Countdown ini hanya menampilkan sisa waktu.
        | Sistem backend tetap bertanggung jawab atas timeout.
        */

        function updateCountdowns() {

            document.querySelectorAll('[data-deadline]').forEach(element => {

                const deadline = Number(element.dataset.deadline) * 1000;

                const remaining = Math.max(
                    0,
                    Math.floor((deadline - Date.now()) / 1000)
                );

                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;

                if (remaining <= 0) {

                    element.textContent =
                        'Waktu reservasi habis. Menunggu sistem memproses antrean.';

                } else {

                    element.textContent =
                        'Sisa waktu konfirmasi pegawai: ' +
                        String(minutes).padStart(2, '0') +
                        ':' +
                        String(seconds).padStart(2, '0');

                }

            });

        }

        updateCountdowns();

        setInterval(updateCountdowns, 1000);


        /*
        |--------------------------------------------------------------------------
        | AUTO REFRESH
        |--------------------------------------------------------------------------
        | Memperbarui informasi antrean dan mesin setiap 30 detik.
        */

        setTimeout(function() {

            const activeElement = document.activeElement;

            const isEditing = activeElement && ['INPUT', 'SELECT', 'TEXTAREA'].includes(
                activeElement.tagName
            );

            if (
                document.visibilityState === 'visible' &&
                !isEditing
            ) {
                window.location.reload();
            }

        }, 30000);

    });
</script>

@endpush