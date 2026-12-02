
@extends('owner.layout.app')

@section('title', 'Dashboard Owner')
@section('page-title', 'Dashboard Owner')

@push('styles')
<style>
    .owner-dashboard { color:#183153; }
    .owner-stats {
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:13px;
        margin-bottom:18px;
    }
    .owner-stat {
        background:white;
        border:1px solid #e3eaf3;
        border-radius:13px;
        padding:16px;
        min-width:0;
    }
    .owner-stat-top {
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:8px;
    }
    .owner-stat-icon {
        width:34px;height:34px;
        display:flex;align-items:center;justify-content:center;
        border-radius:9px;
        background:#edf4ff;color:#315b99;
    }
    .owner-stat-label {font-size:10px;color:#8193ad;}
    .owner-stat-value {
        margin-top:10px;
        font-size:21px;
        font-weight:700;
        color:#183153;
        overflow-wrap:anywhere;
    }
    .owner-stat-note {font-size:9px;color:#8193ad;margin-top:4px;}
    .owner-panel {
        background:white;
        border:1px solid #e3eaf3;
        border-radius:13px;
        padding:17px;
        min-width:0;
    }
    .owner-panel-title {
        font-size:13px;
        font-weight:700;
        color:#183153;
    }
    .owner-panel-subtitle {
        font-size:10px;
        color:#8193ad;
        margin-top:3px;
    }
    .owner-middle-grid {
        display:grid;
        grid-template-columns:minmax(0,1.6fr) minmax(260px,.8fr);
        gap:14px;
        margin-bottom:15px;
    }
    .owner-bottom-grid {
        display:grid;
        grid-template-columns:minmax(0,1.5fr) minmax(260px,.8fr);
        gap:14px;
        margin-top:15px;
    }
    /* Grafik pendapatan mingguan: stacked column chart */
    .revenue-chart-scroll {
        width:100%;
        overflow-x:auto;
        margin-top:22px;
        padding:8px 0 2px;
    }
    .revenue-chart-layout {
        display:grid;
        grid-template-columns:58px minmax(0,1fr);
        gap:10px;
        min-width:560px;
    }
    .revenue-y-axis {
        position:relative;
        height:220px;
    }
    .revenue-y-axis-label {
        position:absolute;
        right:0;
        transform:translateY(50%);
        color:#8193ad;
        font-size:9px;
        line-height:1;
        white-space:nowrap;
        font-variant-numeric:tabular-nums;
    }
    .revenue-plot-wrap {min-width:0;}
    .revenue-plot {
        position:relative;
        height:220px;
        border-bottom:1px solid #dce5f0;
        background:repeating-linear-gradient(
            to top,
            #e7edf5 0,
            #e7edf5 1px,
            transparent 1px,
            transparent 25%
        );
    }
    .revenue-columns {
        position:absolute;
        inset:0;
        display:grid;
        grid-template-columns:repeat(7,minmax(0,1fr));
        gap:10px;
        padding:0 4px;
    }
    .revenue-column {
        position:relative;
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:flex-end;
        min-width:0;
        height:100%;
    }
    .revenue-value {
        position:absolute;
        left:50%;
        bottom:calc(var(--bar-height) + 6px);
        z-index:2;
        transform:translateX(-50%);
        color:#315b99;
        font-size:9px;
        line-height:1;
        font-weight:700;
        white-space:nowrap;
        font-variant-numeric:tabular-nums;
    }
    .revenue-stack {
        position:relative;
        z-index:1;
        display:flex;
        flex-direction:column;
        width:min(46px,70%);
        min-height:0;
        overflow:hidden;
        border-radius:6px 6px 0 0;
        box-shadow:0 1px 3px rgba(24,49,83,.10);
    }
    .revenue-regular {
        display:block;
        flex:0 0 auto;
        width:100%;
        background:#315b99;
    }
    .revenue-coin {
        display:block;
        flex:0 0 auto;
        width:100%;
        background:#82a5d5;
    }
    .revenue-empty-overlay {
        position:absolute;
        inset:0;
        z-index:3;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:12px;
        background:rgba(255,255,255,.78);
        color:#8193ad;
        font-size:11px;
        text-align:center;
    }
    .revenue-x-axis {
        display:grid;
        grid-template-columns:repeat(7,minmax(0,1fr));
        gap:10px;
        padding:9px 4px 0;
    }
    .revenue-x-label {
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:3px;
        min-width:0;
        color:#526b8a;
        text-align:center;
    }
    .revenue-x-label strong {
        font-size:10px;
        font-weight:700;
    }
    .revenue-x-label small {
        color:#91a0b4;
        font-size:9px;
        white-space:nowrap;
    }
    .chart-legend {
        display:flex;
        gap:15px;
        flex-wrap:wrap;
        font-size:9px;
        color:#637b99;
    }
    .legend-dot {
        display:inline-block;
        width:8px;
        height:8px;
        border-radius:50%;
        margin-right:5px;
    }
    .distribution-item {margin-top:17px;}
    .distribution-heading {
        display:flex;justify-content:space-between;
        gap:8px;font-size:10px;margin-bottom:6px;
    }
    .distribution-track {
        height:7px;border-radius:20px;
        background:#edf1f7;overflow:hidden;
    }
    .distribution-fill {
        height:100%;border-radius:20px;
        background:#315b99;
    }
    .owner-table-wrap {overflow-x:auto;margin-top:13px;}
    .owner-table {
        width:100%;border-collapse:collapse;
        text-align:left;white-space:nowrap;
    }
    .owner-table th {
        background:#f1f5fb;color:#637b99;
        font-size:9px;font-weight:600;
        padding:10px;
    }
    .owner-table td {
        padding:11px 10px;
        border-bottom:1px solid #edf1f6;
        font-size:10px;
    }
    .owner-table tr:last-child td {border-bottom:0;}
    .owner-status {
        display:inline-block;border-radius:20px;
        padding:4px 8px;font-size:9px;
        background:#eaf1fc;color:#315b99;
    }
    .owner-status.success {background:#dcfce7;color:#087c47;}
    .owner-status.danger {background:#fee2e2;color:#b42318;}
    .owner-status.warning {background:#fff0dc;color:#a65b12;}
    .owner-activity {
        display:flex;gap:10px;
        padding:12px 0;
        border-bottom:1px solid #edf1f6;
    }
    .owner-activity:last-child {border-bottom:0;}
    .activity-icon {
        width:30px;height:30px;flex:none;
        display:flex;align-items:center;justify-content:center;
        border-radius:9px;background:#edf4ff;
        color:#315b99;font-size:11px;
    }
    .activity-content {min-width:0;}
    .activity-content p {font-size:10px;line-height:1.5;}
    .activity-content small {font-size:9px;color:#8193ad;}
    .owner-machine-list {display:flex;flex-direction:column;gap:10px;margin-top:14px;}
    .owner-machine {
        display:flex;align-items:center;gap:10px;
        background:#f6f9fd;border:1px solid #e5ecf5;
        border-radius:10px;padding:11px;
    }
    .owner-machine-icon {
        width:34px;height:34px;display:flex;
        align-items:center;justify-content:center;
        background:#e7effc;color:#315b99;border-radius:9px;
    }
    .owner-machine-info {flex:1;min-width:0;}
    .owner-machine-info strong {font-size:10px;display:block;}
    .owner-machine-info small {font-size:9px;color:#8193ad;}
    .owner-machine-count {font-size:10px;font-weight:700;color:#087c47;}
    .owner-empty {
        text-align:center;padding:25px 10px;
        color:#8193ad;font-size:11px;
    }
    @media(max-width:1100px) {
        .owner-stats {grid-template-columns:repeat(2,minmax(0,1fr));}
    }
    @media(max-width:850px) {
        .owner-middle-grid,.owner-bottom-grid {grid-template-columns:1fr;}
    }
    @media(max-width:480px) {
        .owner-stats {grid-template-columns:1fr;}
        .owner-panel {padding:13px;}
    }
</style>
@endpush

@section('content')
<div class="owner-dashboard">

    {{-- HEADER DASHBOARD --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#183153]">
                Dashboard Owner
            </h1>
            <p class="mt-1 text-xs text-slate-400">
                Ringkasan dan monitoring operasional Laundry Station.
            </p>
        </div>
        <span class="rounded-full bg-blue-50 px-3 py-2 text-[10px] font-semibold text-[#315b99]">
            <i class="fa-regular fa-calendar mr-1"></i>
            {{ now()->translatedFormat('d F Y') }}
        </span>
    </div>

    {{-- RINGKASAN UTAMA --}}
    <section class="owner-stats">

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Pendapatan Bulan Ini</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-wallet"></i></span>
            </div>
            <div class="owner-stat-value">
                Rp{{ number_format($monthlyRevenue,0,',','.') }}
            </div>
            <p class="owner-stat-note">Transaksi yang sudah dibayar</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Total Transaksi</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-receipt"></i></span>
            </div>
            <div class="owner-stat-value">{{ number_format($totalTransactions) }}</div>
            <p class="owner-stat-note">{{ $todayTransactions }} transaksi hari ini</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Pelanggan Aktif</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-users"></i></span>
            </div>
            <div class="owner-stat-value">{{ number_format($activeCustomers) }}</div>
            <p class="owner-stat-note">Akun pelanggan aktif</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Selesai / Pending</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="owner-stat-value">
                {{ $completedTransactions }}
                <span class="text-sm font-normal text-slate-400">
                    / {{ $pendingTransactions }}
                </span>
            </div>
            <p class="owner-stat-note">Transaksi selesai dan menunggu proses</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Mesin Sedang Digunakan</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-arrows-rotate"></i></span>
            </div>
            <div class="owner-stat-value">{{ $runningMachines }}</div>
            <p class="owner-stat-note">Mesin dengan antrean sedang berjalan</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Mesin Tersedia</span>
                <span class="owner-stat-icon" style="background:#dcfce7;color:#087c47">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="owner-stat-value">{{ $availableMachines }}</div>
            <p class="owner-stat-note">Siap digunakan</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Perawatan / Rusak</span>
                <span class="owner-stat-icon" style="background:#fff0dc;color:#a65b12">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </span>
            </div>
            <div class="owner-stat-value">{{ $maintenanceMachines }}</div>
            <p class="owner-stat-note">Mesin yang membutuhkan penanganan</p>
        </article>

        <article class="owner-stat">
            <div class="owner-stat-top">
                <span class="owner-stat-label">Antrean Aktif</span>
                <span class="owner-stat-icon"><i class="fa-solid fa-list-ol"></i></span>
            </div>
            <div class="owner-stat-value">{{ $activeQueues }}</div>
            <p class="owner-stat-note">Antrean belum selesai hari ini</p>
        </article>

    </section>

    {{-- GRAFIK DAN DISTRIBUSI --}}
    <section class="owner-middle-grid">

        <article class="owner-panel">
            <div class="flex flex-wrap justify-between gap-3">
                <div>
                    <h2 class="owner-panel-title">Grafik Pendapatan Mingguan</h2>
                    <p class="owner-panel-subtitle">
                        Perbandingan Reguler dan Self Service (7 hari terakhir)
                    </p>
                </div>
                <div class="chart-legend">
                    <span><i class="legend-dot" style="background:#315b99"></i>Reguler</span>
                    <span><i class="legend-dot" style="background:#82a5d5"></i>Self Service</span>
                </div>
            </div>

            @php
                // Skala grafik dibuat sedikit lebih tinggi dari pendapatan harian
                // tertinggi agar label nominal di atas batang tidak terpotong.
                $chartScale = max((float) ($weeklyMax ?? 0) * 1.2, 1000);

                $formatRevenueChart = static function ($amount) {
                    $amount = max(0, (float) $amount);

                    if ($amount >= 1000000) {
                        return 'Rp' . number_format($amount / 1000000, 1, ',', '.') . ' jt';
                    }

                    if ($amount >= 1000) {
                        return 'Rp' . number_format($amount / 1000, 0, ',', '.') . ' rb';
                    }

                    return 'Rp' . number_format($amount, 0, ',', '.');
                };
            @endphp

            <div class="revenue-chart-scroll">
                <div class="revenue-chart-layout">
                    {{-- Sumbu Y: nominal pendapatan dalam rupiah --}}
                    <div class="revenue-y-axis" aria-hidden="true">
                        @for ($tick = 0; $tick <= 4; $tick++)
                            @php
                                $tickValue = $chartScale * ($tick / 4);
                            @endphp
                            <span class="revenue-y-axis-label" style="bottom:{{ $tick * 25 }}%">
                                {{ $formatRevenueChart($tickValue) }}
                            </span>
                        @endfor
                    </div>

                    <div class="revenue-plot-wrap">
                        {{-- Batang bertumpuk: Reguler + Self Service --}}
                        <div class="revenue-plot"
                             role="img"
                             aria-label="Grafik pendapatan Reguler dan Self Service selama tujuh hari terakhir">
                            <div class="revenue-columns">
                                @foreach($weeklyRevenue as $index => $day)
                                    @php
                                        $dayTotal = (float) ($day['total'] ?? 0);
                                        $dayCoin = (float) ($day['coin'] ?? 0);
                                        $dayRegular = (float) ($day['regular'] ?? 0);

                                        $barHeight = $dayTotal > 0
                                            ? min(100, max(0, ($dayTotal / $chartScale) * 100))
                                            : 0;

                                        $coinPercent = $dayTotal > 0
                                            ? min(100, max(0, ($dayCoin / $dayTotal) * 100))
                                            : 0;

                                        $regularPercent = $dayTotal > 0
                                            ? min(100, max(0, ($dayRegular / $dayTotal) * 100))
                                            : 0;

                                        $chartDate = !empty($day['date'])
                                            ? \Carbon\Carbon::parse($day['date'])
                                            : now()->startOfDay()->subDays(6 - $loop->index);
                                    @endphp

                                    <div class="revenue-column"
                                         style="--bar-height:{{ $barHeight }}%"
                                         title="{{ $chartDate->locale('id')->translatedFormat('d F Y') }} | Total: Rp{{ number_format($dayTotal, 0, ',', '.') }} | Reguler: Rp{{ number_format($dayRegular, 0, ',', '.') }} | Self Service: Rp{{ number_format($dayCoin, 0, ',', '.') }}">
                                        <span class="revenue-value">
                                            {{ $dayTotal > 0 ? $formatRevenueChart($dayTotal) : 'Rp0' }}
                                        </span>

                                        <div class="revenue-stack" style="height:{{ $barHeight }}%">
                                            <div class="revenue-coin" style="height:{{ $coinPercent }}%"></div>
                                            <div class="revenue-regular" style="height:{{ $regularPercent }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if((float) ($weeklyTotal ?? 0) <= 0)
                                <div class="revenue-empty-overlay">
                                    Belum ada pendapatan pada tujuh hari terakhir.
                                </div>
                            @endif
                        </div>

                        {{-- Sumbu X: nama hari dan tanggal --}}
                        <div class="revenue-x-axis">
                            @foreach($weeklyRevenue as $index => $day)
                                @php
                                    $chartDate = !empty($day['date'])
                                        ? \Carbon\Carbon::parse($day['date'])
                                        : now()->startOfDay()->subDays(6 - $loop->index);
                                @endphp

                                <div class="revenue-x-label">
                                    <strong>{{ $chartDate->locale('id')->translatedFormat('D') }}</strong>
                                    <small>{{ $chartDate->format('d/m') }}</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap justify-between gap-2 text-[10px] text-slate-500">
                <span>Total minggu ini:
                    <strong class="text-[#315b99]">
                        Rp{{ number_format($weeklyTotal,0,',','.') }}
                    </strong>
                </span>
                <span>Data transaksi lunas</span>
            </div>
        </article>

        <article class="owner-panel">
            <h2 class="owner-panel-title">Distribusi Layanan</h2>
            <p class="owner-panel-subtitle">Jumlah transaksi berdasarkan layanan bulan ini.</p>

            @forelse($serviceDistribution as $service)
                @php
                    $percentage = $serviceDistributionTotal > 0
                        ? round(($service->transactions_count / $serviceDistributionTotal) * 100)
                        : 0;
                @endphp
                <div class="distribution-item">
                    <div class="distribution-heading">
                        <span class="truncate">
                            {{ $service->name }}
                            ({{ $service->type === 'coin' ? 'Self Service' : 'Reguler' }})
                        </span>
                        <strong>{{ $percentage }}%</strong>
                    </div>
                    <div class="distribution-track">
                        <div class="distribution-fill" style="width:{{ $percentage }}%"></div>
                    </div>
                </div>
            @empty
                <div class="owner-empty">Belum ada data layanan.</div>
            @endforelse
        </article>

    </section>

    {{-- MONITORING MESIN --}}
    <section class="owner-panel mb-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="owner-panel-title">Monitoring Mesin</h2>
                <p class="owner-panel-subtitle">Ringkasan kondisi mesin laundry.</p>
            </div>
            <a href="#"
                class="text-[10px] font-semibold text-[#315b99]">
                Kelola Mesin <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 mt-4">
            @foreach($machineSummary as $machine)
                <div class="owner-machine">
                    <span class="owner-machine-icon">
                        <i class="fa-solid {{ $machine['icon'] }}"></i>
                    </span>
                    <div class="owner-machine-info">
                        <strong>{{ $machine['name'] }}</strong>
                        <small>{{ $machine['total'] }} unit mesin</small>
                    </div>
                    <span class="owner-machine-count">
                        {{ $machine['available'] }} tersedia
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- TRANSAKSI DAN AKTIVITAS --}}
    <section class="owner-bottom-grid">

        <article class="owner-panel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="owner-panel-title">Transaksi Terbaru</h2>
                    <p class="owner-panel-subtitle">Lima transaksi terakhir yang masuk ke sistem.</p>
                </div>
                <a href="#"
                    class="text-[10px] font-semibold text-[#315b99]">
                    Lihat Semua
                </a>
            </div>

            <div class="owner-table-wrap">
                <table class="owner-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $transaction)
                            @php
                                $status = strtolower($transaction->status ?? 'pending');
                                $statusLabel = match($status) {
                                    'completed', 'complete', 'selesai' => 'Selesai',
                                    'cancelled', 'canceled', 'dibatalkan' => 'Dibatalkan',
                                    'verified', 'accepted', 'received' => 'Diterima',
                                    default => 'Menunggu Verifikasi',
                                };
                                $statusClass = match($statusLabel) {
                                    'Selesai' => 'success',
                                    'Dibatalkan' => 'danger',
                                    'Menunggu Verifikasi' => 'warning',
                                    default => '',
                                };
                            @endphp
                            <tr>
                                <td class="font-semibold text-[#315b99]">
                                    {{ $transaction->transaction_code }}
                                </td>
                                <td>{{ $transaction->user?->name ?? 'Pelanggan' }}</td>
                                <td>
                                    {{ $transaction->service?->name ?? '-' }}
                                    <small class="block text-slate-400">
                                        {{ $transaction->service?->type === 'coin' ? 'Self Service' : 'Reguler' }}
                                    </small>
                                </td>
                                <td class="font-semibold">
                                    Rp{{ number_format((float)$transaction->total_amount,0,',','.') }}
                                </td>
                                <td>
                                    <span class="owner-status {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-400 py-8">
                                    Belum ada transaksi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="owner-panel">
            <h2 class="owner-panel-title">Aktivitas Operasional</h2>
            <p class="owner-panel-subtitle">Aktivitas transaksi terbaru.</p>

            @forelse($recentTransactions->take(5) as $transaction)
                <div class="owner-activity">
                    <span class="activity-icon">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                    <div class="activity-content">
                        <p>
                            Transaksi
                            <strong>{{ $transaction->transaction_code }}</strong>
                            dibuat oleh
                            <strong>{{ $transaction->user?->name ?? 'Pelanggan' }}</strong>.
                        </p>
                        <small>{{ $transaction->created_at?->diffForHumans() }}</small>
                    </div>
                </div>
            @empty
                <div class="owner-empty">Belum ada aktivitas operasional.</div>
            @endforelse
        </article>

    </section>

</div>
@endsection
