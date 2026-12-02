@extends('pegawai.layout.app')

@section('title', 'Detail Transaksi')

@section('content')

@php
$isRegular = $transaction->service?->type === 'regular';
$status = strtolower((string) $transaction->status);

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
'unpaid' => 'Belum Dibayar',
'paid' => 'Lunas',
'failed' => 'Gagal',
];

$steps = [
['status' => 'pending', 'label' => 'Pesanan Dibuat',
'description' => 'Pesanan pelanggan berhasil dibuat.'],
['status' => 'received', 'label' => 'Diterima Pegawai',
'description' => 'Berat aktual dikonfirmasi dan pembayaran dicatat.'],
['status' => 'processing', 'label' => 'Sedang Diproses',
'description' => 'Cucian sedang dikerjakan oleh pegawai.'],
['status' => 'completed', 'label' => 'Selesai',
'description' => 'Pengerjaan selesai dan cucian siap diambil.'],
];

$stepOrder = ['pending', 'received', 'processing', 'completed'];
$currentStep = array_search($status, $stepOrder, true);
@endphp

<style>
    .detail-page {
        color: #183153;
    }

    .detail-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 22px;
        flex-wrap: wrap;
    }

    .detail-title {
        font-size: 22px;
        font-weight: 800;
        color: #1d3557;
    }

    .detail-subtitle {
        color: #8292a8;
        font-size: 11px;
        margin-top: 6px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1.2fr .8fr;
        gap: 18px;
        align-items: start;
    }

    .detail-card {
        background: white;
        border: 1px solid #e1e9f3;
        border-radius: 13px;
        padding: 21px;
        margin-bottom: 17px;
    }

    .detail-card h3 {
        font-size: 13px;
        color: #1d3557;
        margin: 0 0 18px;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #edf1f6;
        font-size: 11px;
    }

    .detail-row:last-child {
        border-bottom: 0;
    }

    .detail-label {
        color: #8191a7;
    }

    .detail-value {
        color: #29415f;
        font-weight: 600;
        text-align: right;
    }

    .detail-total {
        background: #f2f6fc;
        padding: 8px 15px;
        border-radius: 9px;
        margin-top: 12px;
    }

    .detail-total .detail-value {
        color: #315b99;
        font-size: 18px;
    }

    .detail-alert {
        padding: 13px;
        background: #edf5ff;
        color: #315b99;
        border-radius: 8px;
        font-size: 11px;
        line-height: 1.6;
        margin-bottom: 15px;
    }

    .detail-alert.success {
        background: #eaf8ef;
        color: #16834b;
    }

    .detail-alert.warning {
        background: #fff5e8;
        color: #a96819;
    }

    .detail-alert.danger {
        background: #fff0f0;
        color: #c0392b;
    }

    .detail-badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
    }

    .detail-badge.warning {
        background: #fff1df;
        color: #bd701c;
    }

    .detail-badge.info {
        background: #edf3fc;
        color: #315b99;
    }

    .detail-badge.success {
        background: #e4f8eb;
        color: #16834b;
    }

    .detail-badge.danger {
        background: #ffebeb;
        color: #d33c3c;
    }

    .detail-input {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 12px;
        border: 1px solid #dce5f0;
        border-radius: 8px;
        margin-top: 8px;
        font-size: 12px;
    }

    .detail-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 11px 16px;
        border: 0;
        border-radius: 8px;
        background: #315b99;
        color: white;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }

    .detail-button:hover {
        background: #244878;
        color: white;
    }

    .detail-button.success-button {
        background: #16834b;
    }

    .detail-button.success-button:hover {
        background: #116b3c;
    }

    .detail-button.full {
        width: 100%;
        margin-top: 17px;
    }

    .detail-back {
        color: #536780;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
    }

    /* TRACKING */

    .tracking-list {
        display: flex;
        flex-direction: column;
    }

    .tracking-item {
        display: flex;
        gap: 13px;
        position: relative;
        min-height: 76px;
    }

    .tracking-item:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 14px;
        top: 31px;
        bottom: -2px;
        width: 2px;
        background: #e3eaf3;
    }

    .tracking-marker {
        width: 30px;
        height: 30px;
        min-width: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #edf1f6;
        color: #9aa9bb;
        font-size: 11px;
        z-index: 1;
    }

    .tracking-item.is-done .tracking-marker {
        background: #e4f8eb;
        color: #16834b;
    }

    .tracking-item.is-current .tracking-marker {
        background: #315b99;
        color: white;
    }

    .tracking-item.is-done:not(:last-child)::before {
        background: #83c99d;
    }

    .tracking-copy {
        padding: 2px 0 20px;
    }

    .tracking-copy strong {
        display: block;
        color: #718096;
        font-size: 11px;
        margin-bottom: 5px;
    }

    .tracking-item.is-done .tracking-copy strong {
        color: #29415f;
    }

    .tracking-item.is-current .tracking-copy strong {
        color: #315b99;
        font-weight: 800;
    }

    .tracking-copy p {
        margin: 0;
        color: #91a0b3;
        font-size: 10px;
        line-height: 1.6;
    }

    .detail-error {
        color: #dc3545;
        font-size: 10px;
        margin-top: 6px;
    }

    @media(max-width: 900px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="detail-page">

    {{-- HEADER --}}
    <div class="detail-header">
        <div>
            <div class="detail-title">Detail Transaksi</div>
            <div class="detail-subtitle">
                Informasi pesanan dan perkembangan transaksi pelanggan.
            </div>
        </div>

        <a href="{{ $isRegular
            ? route('cashier.transactions.regular')
            : route('cashier.transactions.coin') }}"
            class="detail-back">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali
        </a>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('success'))
    <div class="detail-alert success">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="detail-alert danger">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="detail-alert danger">
        <strong>Terjadi kesalahan:</strong>
        <ul>
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="detail-grid">

        {{-- KOLOM KIRI --}}
        <div>

            {{-- INFORMASI TRANSAKSI --}}
            <div class="detail-card">
                <h3>
                    <i class="fa-solid fa-receipt"></i>
                    Informasi Transaksi
                </h3>

                <div class="detail-row">
                    <span class="detail-label">Kode Transaksi</span>
                    <span class="detail-value">
                        {{ $transaction->transaction_code }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Tanggal</span>
                    <span class="detail-value">
                        {{ $transaction->created_at->format('d/m/Y H:i') }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Jenis Layanan</span>
                    <span class="detail-value">
                        {{ $transaction->service->name }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Tipe</span>
                    <span class="detail-value">
                        {{ $isRegular ? 'Reguler / Drop Off' : 'Self Service / Coin' }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Status Transaksi</span>
                    <span class="detail-value">
                        <span class="detail-badge {{ $statusTones[$status] ?? '' }}">
                            {{ $statusLabels[$status] ?? ucfirst($status) }}
                        </span>
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Status Pembayaran</span>
                    <span class="detail-value">
                        {{ $transaction->reward_redemption_id
                            ? 'Gratis (Reward Stamp)'
                            : ($paymentLabels[$transaction->payment_status] ?? ucfirst($transaction->payment_status)) }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Metode Pembayaran</span>
                    <span class="detail-value">
                        {{ strtoupper($transaction->payment_method ?? '-') }}
                    </span>
                </div>
            </div>

            {{-- INFORMASI PELANGGAN --}}
            <div class="detail-card">
                <h3>
                    <i class="fa-solid fa-user"></i>
                    Informasi Pelanggan
                </h3>

                <div class="detail-row">
                    <span class="detail-label">Nama</span>
                    <span class="detail-value">
                        {{ $transaction->user->name }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Username</span>
                    <span class="detail-value">
                        {{ $transaction->user->username ?? '-' }}
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Nomor HP</span>
                    <span class="detail-value">
                        {{ $transaction->user->phone ?? '-' }}
                    </span>
                </div>
            </div>

            {{-- TRACKING KHUSUS REGULER --}}
            @if($isRegular)
            <div class="detail-card">
                <h3>
                    <i class="fa-solid fa-route"></i>
                    Tracking Status Laundry Reguler
                </h3>

                @if(in_array($status, ['cancelled', 'canceled']))
                <div class="detail-alert danger">
                    Transaksi ini telah dibatalkan.
                </div>
                @else
                <div class="tracking-list">

                    @foreach($steps as $step)
                    @php
                    $index = $loop->index;
                    $done = $currentStep !== false
                    && $index <= $currentStep;
                        $current=$currentStep !==false
                        && $index===$currentStep;
                        @endphp

                        <div class="tracking-item
                                    {{ $done ? 'is-done' : '' }}
                                    {{ $current ? 'is-current' : '' }}">

                        <div class="tracking-marker">
                            @if($done)
                            <i class="fa-solid fa-check"></i>
                            @else
                            <i class="fa-regular fa-circle"></i>
                            @endif
                        </div>

                        <div class="tracking-copy">
                            <strong>{{ $step['label'] }}</strong>
                            <p>{{ $step['description'] }}</p>
                        </div>
                </div>
                @endforeach

            </div>
            @endif
        </div>
        @endif

    </div>

    {{-- KOLOM KANAN --}}
    <div>

        {{-- BERAT CUCIAN --}}
        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-weight-scale"></i>
                Informasi Berat Cucian
            </h3>

            <div class="detail-row">
                <span class="detail-label">Berat Input Pelanggan</span>
                <span class="detail-value">
                    {{ $transaction->weight_input ?? '-' }} kg
                </span>
            </div>

            <div class="detail-row">
                <span class="detail-label">Berat Aktual</span>
                <span class="detail-value">
                    {{ $transaction->actual_weight !== null
                            ? $transaction->actual_weight . ' kg'
                            : 'Belum dikonfirmasi' }}
                </span>
            </div>
        </div>

        {{-- PEMBAYARAN --}}
        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-money-bill-wave"></i>
                Rincian Pembayaran
            </h3>

            <div class="detail-row">
                <span class="detail-label">Subtotal</span>
                <span class="detail-value">
                    Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}
                </span>
            </div>

            <div class="detail-row">
                <span class="detail-label">Diskon</span>
                <span class="detail-value">
                    Rp {{ number_format($transaction->discount_amount, 0, ',', '.') }}
                </span>
            </div>

            <div class="detail-total">
                <div class="detail-row">
                    <span class="detail-label">Total Pembayaran</span>
                    <span class="detail-value">
                        Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- AKSI TRANSAKSI REGULER --}}
        @if($isRegular)

        {{-- PENDING: KONFIRMASI BERAT --}}
        @if($status === 'pending' && $transaction->actual_weight === null)

        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-scale-balanced"></i>
                Konfirmasi Berat Cucian
            </h3>

            <div class="detail-alert">
                Masukkan berat aktual setelah pelanggan menyerahkan
                pakaian. Sistem akan menghitung ulang total pembayaran.
            </div>

            <form
                action="{{ route('cashier.transactions.confirm-regular', $transaction->id) }}"
                method="POST">

                @csrf

                <label for="actual_weight"
                    style="font-size:11px;font-weight:600;">
                    Berat Aktual (kg)
                </label>

                <input
                    type="number"
                    name="actual_weight"
                    id="actual_weight"
                    class="detail-input"
                    step="0.01"
                    min="0.1"
                    max="100"
                    value="{{ old('actual_weight', $transaction->weight_input) }}"
                    required>

                @error('actual_weight')
                <div class="detail-error">{{ $message }}</div>
                @enderror

                <button type="submit"
                    class="detail-button full"
                    onclick="return confirm('Konfirmasi berat aktual dan catat pembayaran?')">

                    <i class="fa-solid fa-check"></i>
                    Konfirmasi Berat & Pembayaran
                </button>
            </form>
        </div>

        {{-- RECEIVED: MULAI PROSES --}}
        @elseif($status === 'received')

        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-play-circle"></i>
                Mulai Pengerjaan
            </h3>

            <div class="detail-alert">
                Berat cucian telah dikonfirmasi dan pembayaran
                telah dicatat. Pegawai dapat memulai pengerjaan laundry.
            </div>

            @if($transaction->payment_status === 'paid'
            && $transaction->actual_weight !== null)

            <form
                action="{{ route('cashier.transactions.regular.start', $transaction->id) }}"
                method="POST">

                @csrf
                @method('PATCH')

                <button type="submit"
                    class="detail-button full"
                    onclick="return confirm('Mulai proses pengerjaan laundry?')">

                    <i class="fa-solid fa-play"></i>
                    Mulai Proses Laundry
                </button>
            </form>

            @else

            <div class="detail-alert warning">
                Berat aktual atau pembayaran belum memenuhi syarat.
            </div>

            @endif
        </div>

        {{-- PROCESSING: SELESAIKAN --}}
        @elseif($status === 'processing')

        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-clipboard-check"></i>
                Penyelesaian Laundry
            </h3>

            <div class="detail-alert">
                Pesanan sedang dikerjakan. Setelah seluruh proses
                laundry selesai, pegawai dapat menyelesaikan transaksi.
            </div>

            <form
                action="{{ route('cashier.transactions.regular.complete', $transaction->id) }}"
                method="POST">

                @csrf
                @method('PATCH')

                <button type="submit"
                    class="detail-button success-button full"
                    onclick="return confirm('Apakah cucian sudah selesai dan siap diambil pelanggan?')">

                    <i class="fa-solid fa-circle-check"></i>
                    Selesaikan Pesanan
                </button>
            </form>
        </div>

        {{-- COMPLETED --}}
        @elseif($status === 'completed')

        <div class="detail-alert success">
            <i class="fa-solid fa-circle-check"></i>
            <strong>Transaksi selesai.</strong>
            Cucian sudah selesai dikerjakan dan siap diambil pelanggan.
        </div>

        @elseif(in_array($status, ['cancelled', 'canceled']))

        <div class="detail-alert danger">
            Transaksi telah dibatalkan.
        </div>

        @endif

        @endif

        {{-- SELF SERVICE / COIN TETAP DIPERTAHANKAN --}}
        @if(!$isRegular
        && $status === 'pending'
        && (
            $transaction->payment_status === 'unpaid' ||
            ($transaction->payment_status === 'paid' && $transaction->reward_redemption_id)
        ))

        @php
        $calledQueue = $transaction->queues->first(function ($queue) {
        return $queue->status === 'called'
        && $queue->confirmation_required;
        });
        @endphp

        @if($calledQueue)

        <div class="detail-card">
            <h3>
                <i class="fa-solid fa-coins"></i>
                {{ $transaction->reward_redemption_id ? 'Verifikasi Reward Self Service' : 'Konfirmasi Pembayaran Coin' }}
            </h3>

            <div class="detail-alert">
                Antrean pelanggan sudah dipanggil.
                @if($transaction->reward_redemption_id)
                    Reward gratis sudah digunakan. Pastikan pelanggan sudah datang dan verifikasi berat aktual sebelum proses dimulai.
                @else
                    Pastikan pelanggan sudah datang, membayar, dan menerima koin.
                @endif
            </div>

            <div class="detail-row">
                <span class="detail-label">Tahap Antrean</span>
                <span class="detail-value">
                    {{ ucfirst($calledQueue->stage) }}
                </span>
            </div>

            <div class="detail-row">
                <span class="detail-label">Nomor Antrean</span>
                <span class="detail-value">
                    #{{ $calledQueue->queue_number }}
                </span>
            </div>

            <div class="detail-row">
                <span class="detail-label">{{ $transaction->reward_redemption_id ? 'Total Reward' : 'Total Pembayaran' }}</span>
                <span class="detail-value">
                    {{ $transaction->reward_redemption_id ? 'GRATIS' : 'Rp ' . number_format($transaction->total_amount, 0, ',', '.') }}
                </span>
            </div>

            <form
                action="{{ route('cashier.transactions.confirm-coin', $transaction->id) }}"
                method="POST">

                @csrf

                @if(is_null($transaction->actual_weight))
                <label for="coin_actual_weight" class="detail-label" style="display:block;margin:10px 0 5px;">
                    Berat Aktual Cucian (kg)
                </label>
                <input type="number"
                    name="actual_weight"
                    id="coin_actual_weight"
                    class="detail-input"
                    step="0.01"
                    min="0.1"
                    max="8"
                    value="{{ old('actual_weight', $transaction->weight_input) }}"
                    required>
                @endif

                <button type="submit"
                    class="detail-button full"
                    onclick="return confirm('{{ $transaction->reward_redemption_id ? 'Pastikan reward gratis dan berat aktual sudah benar. Lanjutkan?' : 'Pastikan pembayaran dan penyerahan koin sudah dilakukan. Lanjutkan?' }}')">

                    <i class="fa-solid fa-circle-check"></i>
                    {{ $transaction->reward_redemption_id ? 'Verifikasi Reward & Mulai Proses' : 'Konfirmasi Pembayaran & Penyerahan Koin' }}
                </button>
            </form>
        </div>

        @else

        <div class="detail-alert">
            <i class="fa-solid fa-clock"></i>
            Konfirmasi pembayaran tersedia setelah antrean pelanggan dipanggil.
        </div>

        @endif
        @endif

    </div>
</div>
</div>

@endsection