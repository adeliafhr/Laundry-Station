@extends('customer.layout.app')

@section('title', 'Dashboard Customer')

@php
$name = $user->name ?? 'Pelanggan';

$isWasherQueue = function ($queue) {
    $stage = strtolower(trim((string) ($queue->stage ?? '')));
    $machineType = strtolower(trim((string) ($queue->machine?->type ?? '')));

    return in_array($stage, [
        'washer', 'wash', 'washing', 'cuci', 'pencucian'
    ], true) || in_array($machineType, [
        'cuci', 'washer'
    ], true);
};

$isDryerQueue = function ($queue) {
    $stage = strtolower(trim((string) ($queue->stage ?? '')));
    $machineType = strtolower(trim((string) ($queue->machine?->type ?? '')));

    return in_array($stage, [
        'dryer', 'dry', 'drying', 'pengering', 'pengeringan'
    ], true) || in_array($machineType, [
        'pengering', 'dryer'
    ], true);
};

$runningWasher = $runningQueues->first($isWasherQueue);
$runningDryer = $runningQueues->first($isDryerQueue);

$nextWasher = $nextQueues->first($isWasherQueue);
$nextDryer = $nextQueues->first($isDryerQueue);

$serviceTypeLabel = fn ($transaction) =>
    ($transaction->service?->type === 'coin')
        ? 'Self Service'
        : 'Reguler';
@endphp

@push('styles')
<style>
    .welcome-banner {
        position: relative;
        display: flex;
        min-height: 190px;
        align-items: center;
        justify-content: space-between;
        overflow: hidden;
        border: 1px solid #d8e5f5;
        border-radius: 17px;
        background: linear-gradient(110deg, #eaf3ff, #dceafa);
        padding: 25px 34px;
        margin-bottom: 17px;
    }

    .welcome-copy {
        position: relative;
        z-index: 2;
        max-width: 68%;
    }

    .welcome-copy h1 {
        margin: 0 0 8px;
        font-size: clamp(22px, 2vw, 30px);
        font-weight: 700;
        color: #183153;
    }

    .welcome-copy p {
        max-width: 580px;
        margin: 0 0 15px;
        color: #637b99;
        font-size: 12px;
        line-height: 1.7;
    }

    .welcome-art {
        position: absolute;
        right: 25px;
        bottom: 0;
        width: 250px;
        height: 180px;
        object-fit: contain;
    }

    .stamp-redeem-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border: 0;
        border-radius: 9px;
        background: #315b99;
        color: #fff;
        padding: 9px 13px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
    }

    .stamp-redeem-button:hover {
        background: #234779;
    }

    .stamp-redeem-button.is-disabled {
        background: #e2e8f0;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .stamp-redeem-button.is-disabled:hover {
        background: #e2e8f0;
    }

    .stamp-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px 12px;
        margin-top: auto;
        padding-top: 11px;
        border-top: 1px solid #edf0f5;
    }

    .stamp-history-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #315b99;
        font-size: 10px;
        font-weight: 700;
        text-decoration: none;
    }

    .stamp-history-link:hover {
        color: #234779;
        text-decoration: none;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: stretch;
        gap: 15px;
        margin-bottom: 17px;
    }

    .summary-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 220px;
        border: 1px solid #e1e9f3;
        border-radius: 15px;
        background: #fff;
        padding: 17px;
        color: inherit;
        box-sizing: border-box;
    }

    .summary-main-link,
    .summary-main-content {
        display: flex;
        flex: 1;
        flex-direction: column;
        min-width: 0;
        color: inherit;
        text-decoration: none;
    }

    .summary-main-link:hover {
        color: inherit;
        text-decoration: none;
    }

    .summary-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .summary-left {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .summary-icon {
        display: flex;
        width: 42px;
        height: 42px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        background: #edf4ff;
        color: #315b99;
    }

    .summary-icon.green {
        background: #dcfce7;
        color: #16a765;
    }

    .summary-card h3 {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: #183153;
    }

    .summary-card p {
        margin: 3px 0 0;
        font-size: 10px;
        color: #8193ad;
        line-height: 1.5;
    }

    .summary-value {
        color: #315b99;
        font-size: 16px;
        font-weight: 700;
        white-space: nowrap;
    }

    .progress-track {
        height: 6px;
        margin-top: 12px;
        overflow: hidden;
        border-radius: 99px;
        background: #edf1f7;
    }

    .progress-bar {
        height: 100%;
        border-radius: 99px;
        background: #315b99;
        transition: width .25s ease;
    }

    .summary-bottom {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 6px 12px;
        border-top: 1px solid #edf0f5;
        margin-top: 12px;
        padding-top: 10px;
        color: #8193ad;
        font-size: 10px;
    }

    .summary-bottom i {
        color: #315b99;
    }

    .summary-preview-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 12px;
    }

    .summary-preview-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border: 1px solid #edf1f7;
        border-radius: 10px;
        background: #f8faff;
        padding: 9px 11px;
    }

    .summary-preview-info {
        min-width: 0;
    }

    .summary-preview-info strong {
        display: block;
        overflow: hidden;
        color: #27466f;
        font-size: 10px;
        font-weight: 600;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .summary-preview-info span {
        display: block;
        margin-top: 2px;
        color: #8193ad;
        font-size: 9px;
    }

    .summary-preview-price {
        flex: none;
        color: #315b99;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .summary-note {
        margin: 10px 0 0 !important;
        color: #8193ad;
        font-size: 9px !important;
    }

    .summary-redeem-form {
        margin-top: 10px;
    }

    .summary-action {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: auto;
        padding-top: 11px;
        border-top: 1px solid #edf0f5;
        color: #315b99;
        font-size: 10px;
        font-weight: 700;
        text-decoration: none;
    }

    .summary-action:hover {
        color: #234779;
        text-decoration: none;
    }

    .summary-action i {
        flex: none;
    }

    .dashboard-section {
        margin-bottom: 17px;
        padding: 18px;
    }

    .section-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .section-head h2 {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
    }

    .section-head p {
        margin: 3px 0 0;
        font-size: 10px;
        color: #8193ad;
    }

    .active-grid,
    .queue-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .order-card,
    .queue-card {
        min-width: 0;
        border: 1px solid #e0e8f2;
        border-radius: 12px;
        background: #f6f9fd;
        padding: 14px;
    }

    .order-top,
    .queue-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .order-code {
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
    }

    .order-type {
        border-radius: 20px;
        background: #e2ecfb;
        padding: 4px 9px;
        color: #315b99;
        font-size: 9px;
    }

    .order-name {
        margin: 8px 0 13px;
        font-size: 12px;
        font-weight: 600;
    }

    .timeline {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 4px;
    }

    .timeline-item {
        min-width: 0;
        text-align: center;
    }

    .timeline-icon {
        display: flex;
        width: 29px;
        height: 29px;
        margin: auto;
        align-items: center;
        justify-content: center;
        border: 1px solid #dce4ef;
        border-radius: 50%;
        background: #fff;
        color: #8294ae;
        font-size: 11px;
    }

    .timeline-icon.done {
        border-color: #315b99;
        background: #315b99;
        color: #fff;
    }

    .timeline-icon.current {
        border: 2px solid #315b99;
        background: #edf4ff;
        color: #315b99;
    }

    .timeline-item span {
        display: block;
        margin-top: 5px;
        color: #657b97;
        font-size: 9px;
    }

    .timeline-item span.active {
        color: #315b99;
        font-weight: 700;
    }

    .queue-card {
        background: #f2f6fc;
        padding: 15px;
    }

    .queue-label {
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
    }

    .queue-state {
        border-radius: 20px;
        background: #e3edfc;
        padding: 4px 9px;
        color: #315b99;
        font-size: 9px;
    }

    .queue-number {
        margin: 8px 0 2px;
        font-size: 17px;
        font-weight: 700;
    }

    .queue-desc {
        color: #7588a2;
        font-size: 10px;
    }

    .queue-bottom {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        border-top: 1px solid #dce5f0;
        margin-top: 12px;
        padding-top: 9px;
        font-size: 10px;
    }

    .bottom-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, .9fr);
        gap: 16px;
    }

    .history-list {
        overflow: hidden;
        border: 1px solid #e1e9f3;
        border-radius: 10px;
    }

    .history-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #e1e9f3;
        padding: 12px;
    }

    .history-item:last-child {
        border-bottom: 0;
    }

    .history-code {
        color: #315b99;
        font-size: 9px;
    }

    .history-name {
        margin: 3px 0;
        font-size: 10px;
        font-weight: 600;
    }

    .history-date {
        color: #8193ad;
        font-size: 9px;
    }

    .history-price {
        text-align: right;
        white-space: nowrap;
        font-size: 11px;
        font-weight: 700;
    }

    .status-pill {
        display: inline-block;
        margin-top: 4px;
        border-radius: 20px;
        padding: 3px 8px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 9px;
    }

    .status-pill.success {
        background: #dcfce7;
        color: #087c47;
    }

    .status-pill.danger {
        background: #fee2e2;
        color: #b42318;
    }

    .machine-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .machine-item {
        display: flex;
        align-items: center;
        gap: 10px;
        border: 1px solid #e3eaf3;
        border-radius: 11px;
        background: #f4f7fc;
        padding: 11px;
    }

    .machine-icon {
        display: flex;
        width: 36px;
        height: 36px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #e3edfc;
        color: #315b99;
    }

    .machine-info {
        flex: 1;
        min-width: 0;
    }

    .machine-info strong {
        display: block;
        font-size: 10px;
    }

    .machine-info p {
        margin: 3px 0 0;
        color: #8193ad;
        font-size: 9px;
    }

    .machine-count {
        border-radius: 20px;
        background: #dcfce7;
        padding: 5px 8px;
        color: #087c47;
        font-size: 9px;
        white-space: nowrap;
    }

    .section-footer {
        margin-top: 12px;
        text-align: right;
    }

    .section-footer a {
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
    }

    @media(max-width:900px) {
        .bottom-grid {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width:700px) {
        .welcome-banner {
            min-height: 170px;
            padding: 20px;
        }

        .welcome-copy {
            max-width: 82%;
        }

        .welcome-art {
            right: -18px;
            width: 155px;
            height: 135px;
            opacity: .45;
        }

        .summary-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .summary-card {
            min-height: 0;
        }

        .active-grid,
        .queue-grid {
            grid-template-columns: 1fr;
        }

        .dashboard-section {
            padding: 14px;
        }
    }

    @media(max-width:420px) {
        .welcome-copy {
            max-width: 100%;
        }

        .welcome-art {
            display: none;
        }
    }
</style>
@endpush

@section('content')
@if($errors->any())
<div class="mb-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
    {{ $errors->first() }}
</div>
@endif

<section class="welcome-banner">
    <div class="welcome-copy">
        <h1>Halo, {{ $name }}!</h1>
        <p>Pantau proses cucian Anda, cek antrean mesin, dan kumpulkan stamp untuk menikmati reward Laundry Station.</p>
        <a href="{{ route('customer.transactions.create') }}" class="ls-button">Buat Pesanan <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <img src="{{ asset('images/dashboard.png') }}" alt="Ilustrasi Laundry Station" class="welcome-art" onerror="this.style.display='none'">
</section>

<section class="summary-grid">
    @php
    $stampTarget = max(1, (int) ($stampTarget ?? 10));
    $currentStamps = max(0, (int) ($currentStamps ?? ($user->stamps ?? 0)));
    $freeWashBalance = max(0, (int) ($freeWashBalance ?? ($user->free_wash_balance ?? 0)));
    $stampRemaining = max(0, $stampTarget - $currentStamps);
    $stampProgress = min(100, ($currentStamps / $stampTarget) * 100);
    $pricePreviewItems = collect($pricePreview ?? [])->take(2);
    @endphp

    <div class="summary-card stamp-summary-card">
        <div class="summary-main-content">
            <div class="summary-top">
                <div class="summary-left">
                    <span class="summary-icon">
                        <i class="fa-solid fa-award"></i>
                    </span>
                    <div>
                        <h3>Stamp Reward</h3>
                        <p>10 stamp ditukar menjadi 1 layanan Self Service Cuci Saja gratis</p>
                    </div>
                </div>

                <div class="summary-value">
                    {{ $currentStamps }} / {{ $stampTarget }}
                </div>
            </div>

            <div class="progress-track">
                <div class="progress-bar" style="width: {{ $stampProgress }}%;"></div>
            </div>

            <div class="summary-bottom">
                <span>{{ $stampRemaining }} stamp lagi untuk reward · Maksimal 1 stamp per hari</span>
                <span>{{ $freeWashBalance }} reward tersedia</span>
            </div>
        </div>

        <div class="stamp-actions">
            @if ($currentStamps >= $stampTarget)
            <form method="POST"
                action="{{ route('customer.rewards.redeem') }}">
                @csrf

                <button type="submit" class="stamp-redeem-button">
                    <i class="fa-solid fa-gift"></i>
                    Tukar {{ $stampTarget }} Stamp
                </button>
            </form>
            @else
            <button type="button"
                disabled
                class="stamp-redeem-button is-disabled">
                <i class="fa-solid fa-gift"></i>
                Tukar {{ $stampTarget }} Stamp
            </button>
            @endif

            <a href="{{ route('customer.history.index', ['stamp_only' => 1]) }}"
                class="stamp-history-link">
                Lihat Riwayat Stamp
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>

    {{-- CARD DAFTAR HARGA DENGAN DUA PREVIEW LAYANAN --}}
    <div class="summary-card">
        <div class="summary-main-content">
            <div class="summary-top">
                <div class="summary-left">
                    <span class="summary-icon">
                        <i class="fa-solid fa-tags"></i>
                    </span>
                    <div>
                        <h3>Daftar Harga</h3>
                        <p>Reguler &amp; Self Service</p>
                    </div>
                </div>
            </div>

            <div class="summary-preview-list">
                @forelse($pricePreviewItems as $service)
                <div class="summary-preview-item">
                    <div class="summary-preview-info">
                        <strong>{{ $service->name }}</strong>
                        <span>
                            {{ $service->type === 'coin' ? 'Self Service / Coin' : 'Reguler / Drop Off' }}
                        </span>
                    </div>

                    <span class="summary-preview-price">
                        Rp{{ number_format((float) $service->price, 0, ',', '.') }}
                    </span>
                </div>
                @empty
                <div class="summary-preview-item">
                    <div class="summary-preview-info">
                        <strong>Belum ada layanan aktif</strong>
                        <span>Daftar harga akan muncul setelah layanan ditambahkan</span>
                    </div>
                    <span class="summary-preview-price">-</span>
                </div>
                @endforelse
            </div>
        </div>

        <a href="{{ route('customer.prices.index') }}" class="summary-action">
            <span>Lihat Harga</span>
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>
</section>

<section class="ls-card dashboard-section">
    <div class="section-head">
        <div>
            <h2>Pesanan Aktif</h2>
            <p>Maksimal 2 pesanan aktif terbaru milik Anda.</p>
        </div>
        <span class="ls-badge">{{ $activeCount }} Aktif</span>
    </div>

    @if($activeTransactions->isNotEmpty())
    <div class="active-grid">
        @foreach($activeTransactions as $transaction)
        @php
        $progress = (int) ($transaction->dashboard_progress ?? 0);
        $label = $transaction->dashboard_status ?? 'Menunggu Verifikasi';
        $steps = $transaction->dashboard_steps ?? [];
        $stepIcons = $transaction->dashboard_step_icons ?? [];
        @endphp
        <article class="order-card">
            <div class="order-top">
                <span class="order-code">{{ $transaction->transaction_code }}</span>
                <span class="order-type">{{ $serviceTypeLabel($transaction) }}</span>
            </div>
            <h3 class="order-name">{{ $transaction->service?->name ?? 'Layanan Laundry' }}</h3>
            <div class="mb-2 text-[10px] text-slate-500">
                {{ $label }}
                @if($transaction->weight_input)
                · {{ rtrim(rtrim(number_format((float)$transaction->weight_input,2,'.',''), '0'), '.') }} kg
                @endif
            </div>
            <div class="timeline">
                @foreach($steps as $index => $step)
                <div class="timeline-item">
                    <div class="timeline-icon {{ $progress >= 0 && $index < $progress ? 'done' : '' }} {{ $progress >= 0 && $index === $progress ? 'current' : '' }}">
                        <i class="fa-solid {{ $progress >= 0 && $index < $progress ? 'fa-check' : ($stepIcons[$index] ?? 'fa-circle') }}"></i>
                    </div>
                    <span class="{{ $progress >= 0 && $index === $progress ? 'active' : '' }}">{{ $step }}</span>
                </div>
                @endforeach
            </div>
        </article>
        @endforeach
    </div>
    <div class="section-footer"><a href="{{ route('customer.history.index') }}">Detail Pesanan <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
    @else
    <div class="ls-empty"><i class="fa-solid fa-basket-shopping"></i><strong>Belum Ada Pesanan Aktif</strong><span class="text-[10px]">Pesanan laundry kamu akan muncul di sini setelah pesanan dibuat.</span></div>
    @endif
</section>

<section class="ls-card dashboard-section">
    <div class="section-head">
        <div>
            <h2>Antrean Sedang Dilayani</h2>
            <p>Informasi antrean mesin cuci dan pengering yang sedang berjalan.</p>
        </div>
        <span class="ls-badge">Live</span>
    </div>
    <div class="queue-grid">
        @foreach([
        ['title'=>'Antrean Mesin Cuci','running'=>$runningWasher,'next'=>$nextWasher,'verb'=>'Sedang mencuci'],
        ['title'=>'Antrean Mesin Pengering','running'=>$runningDryer,'next'=>$nextDryer,'verb'=>'Sedang mengeringkan']
        ] as $item)
        <article class="queue-card">
            <div class="queue-top"><span class="queue-label">{{ $item['title'] }}</span><span class="queue-state">{{ $item['running'] ? 'Sedang Dilayani' : 'Tidak Aktif' }}</span></div>
            @if($item['running'])
            <div class="queue-number">Nomor #{{ $item['running']->queue_number }} • {{ $item['running']->machine?->machine_code ?? 'Mesin belum ditentukan' }}</div>
            <p class="queue-desc">{{ $item['verb'] }} · Durasi {{ $item['running']->duration_minutes }} menit</p>
            @else
            <div class="queue-number text-base">Belum Ada Antrean Aktif</div>
            <p class="queue-desc">Belum ada mesin yang sedang melayani antrean.</p>
            @endif
            <div class="queue-bottom"><span>Berikutnya: <strong>{{ $item['next'] ? '#'.$item['next']->queue_number : 'Belum ada' }}</strong></span><a class="font-semibold text-[#315b99]" href="{{ route('customer.queues.index') }}">Lihat Antrean →</a></div>
        </article>
        @endforeach
    </div>
</section>

<section class="bottom-grid">
    <div class="ls-card dashboard-section">
        <div class="section-head">
            <div>
                <h2>Riwayat Transaksi</h2>
                <p>Dua transaksi terakhir Anda di Laundry Station.</p>
            </div>
        </div>
        @if($transactions->isNotEmpty())
        <div class="history-list">
            @foreach($transactions as $transaction)
            @php
            $label = $transaction->dashboard_status ?? 'Menunggu Verifikasi';
            $badge = $label === 'Selesai' ? 'success' : ($label === 'Dibatalkan' ? 'danger' : '');
            @endphp
            <div class="history-item">
                <div class="min-w-0">
                    <div class="history-code">{{ $transaction->transaction_code }}</div>
                    <div class="history-name">{{ $transaction->service?->name ?? 'Layanan Laundry' }} · {{ $serviceTypeLabel($transaction) }}</div>
                    <div class="history-date">{{ $transaction->created_at?->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="history-price">Rp{{ number_format((float)$transaction->total_amount,0,',','.') }}</div>
                    <span class="status-pill {{ $badge }}">{{ $label }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="ls-empty"><i class="fa-solid fa-receipt"></i><strong>Belum Ada Riwayat Pesanan</strong><span class="text-[10px]">Pesanan yang sudah dibuat akan tampil di sini.</span></div>
        @endif
        <div class="section-footer"><a href="{{ route('customer.history.index') }}">Semua Riwayat <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
    </div>

    <div class="ls-card dashboard-section">
        <div class="section-head">
            <div>
                <h2>Monitoring Mesin</h2>
                <p>Ketersediaan mesin cuci dan pengering saat ini.</p>
            </div>
        </div>
        <div class="machine-list">
            <div class="machine-item">
                <span class="machine-icon"><i class="fa-solid fa-soap"></i></span>
                <div class="machine-info"><strong>Mesin Cuci ({{ $washerMachines->count() }} Unit)</strong>
                    <p>{{ $availableWashers }} mesin siap digunakan</p>
                </div>
                <span class="machine-count">{{ $availableWashers }} Tersedia</span>
            </div>
            <div class="machine-item">
                <span class="machine-icon"><i class="fa-solid fa-wind"></i></span>
                <div class="machine-info"><strong>Mesin Pengering ({{ $dryerMachines->count() }} Unit)</strong>
                    <p>{{ $availableDryers }} mesin siap digunakan</p>
                </div>
                <span class="machine-count">{{ $availableDryers }} Tersedia</span>
            </div>
        </div>
        <div class="section-footer"><a href="{{ route('customer.queues.index') }}">Lihat Status Mesin <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
    </div>
</section>
@endsection