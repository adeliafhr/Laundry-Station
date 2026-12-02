@extends('customer.layout.app')

@section('title', 'Buat Pesanan')

@php
    // Ambil pilihan dari old input terlebih dahulu, lalu query string hasil redeem.
    $requestedType = old(
        'service_type',
        request()->query('service_type', $defaultServiceType ?? 'regular')
    );

    $selectedType = $requestedType === 'coin' ? 'coin' : 'regular';
    $fromReward = request()->boolean('from_reward');

    $rewardEligibleService = $rewardEligibleService ?? null;

    // Fallback: cari sendiri layanan Cuci Saja jika controller belum mengirimkannya.
    if (!$rewardEligibleService) {
        $rewardEligibleService = $selfServices->first(function ($service) {
            $name = mb_strtolower(trim(preg_replace('/\s+/', ' ', $service->name)));

            return in_array($name, [
                'cuci saja',
                'cuci saja (basah)',
                'cuci basah',
            ], true);
        });
    }

    $freeWashBalance = max(0, (int) ($freeWashBalance ?? ($user->free_wash_balance ?? 0)));

    $requestedServiceId = old(
        'service_id',
        request()->query('service_id', $defaultServiceId ?? null)
    );

    $rewardChecked = (bool) old(
        'use_reward',
        request()->boolean('use_reward') || ($autoUseReward ?? false)
    );

    // Jika pengguna datang dari tombol Tukar Stamp, paksa ke Cuci Saja.
    if ($fromReward) {
        $selectedType = 'coin';
        $rewardChecked = true;

        if ($rewardEligibleService) {
            $requestedServiceId = $rewardEligibleService->id;
        }
    }

    $availableServices = $selectedType === 'coin'
        ? $selfServices
        : $regularServices;

    $selectedService = $availableServices->firstWhere('id', $requestedServiceId);

    if (!$selectedService && $fromReward && $rewardEligibleService) {
        $selectedService = $availableServices->firstWhere('id', $rewardEligibleService->id);
    }

    $selectedService = $selectedService ?? $availableServices->first();
    $selectedId = $selectedService?->id;

    // Reward hanya bisa dicentang jika saldo voucher masih tersedia.
    $rewardChecked = $rewardChecked && $freeWashBalance > 0;

    $isPerKg = $selectedService
        && $selectedService->type === 'regular'
        && strtolower(trim($selectedService->name)) === 'setrika per kg';
@endphp

@push('styles')
<style>
    .transaction-page {
        min-height: calc(100vh - 132px);
    }

    .transaction-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 14px;
    }

    .transaction-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.65fr) minmax(290px, .8fr);
        gap: 16px;
        align-items: start;
    }

    .service-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .service-grid.has-odd-last>.service-choice:last-child {
        grid-column: 1 / -1;
        width: calc(50% - 5px);
        justify-self: center;
    }

    .service-choice {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 65px;
        border: 1.5px solid #dfe7f1;
        border-radius: 11px;
        padding: 11px 13px;
        background: #fff;
        cursor: pointer;
        text-align: left;
        transition: .2s;
    }

    .service-choice:hover {
        border-color: #8ba8d0;
        background: #f8faff;
    }

    .service-choice.selected {
        border-color: #315b99;
        background: #f1f6ff;
        box-shadow: 0 0 0 1px #315b99;
    }

    .service-choice .dot {
        width: 15px;
        height: 15px;
        flex: none;
        border: 1.5px solid #a9b8ca;
        border-radius: 50%;
    }

    .service-choice.selected .dot {
        border: 4px solid #315b99;
        background: white;
    }

    .type-switch {
        display: inline-flex;
        gap: 4px;
        border-radius: 11px;
        background: #edf2f8;
        padding: 4px;
    }

    .type-switch button {
        border: 0;
        border-radius: 8px;
        padding: 9px 15px;
        color: #526780;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        background: transparent;
    }

    .type-switch button.active {
        background: #315b99;
        color: white;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 7px 0;
        font-size: 11px;
    }

    .info-box {
        display: flex;
        gap: 11px;
        border: 1px solid #dce8f7;
        border-radius: 11px;
        background: #f1f6ff;
        padding: 12px;
    }

    .info-icon {
        display: flex;
        width: 36px;
        height: 36px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: white;
        color: #315b99;
    }

    .weight-warning {
        display: none;
        margin-top: 7px;
        color: #dc2626;
        font-size: 10px;
        line-height: 1.5;
        font-weight: 500;
    }

    .weight-warning.show {
        display: block;
    }

    @media(max-width: 1050px) {
        .transaction-grid {
            grid-template-columns: minmax(0, 1.4fr) minmax(270px, .8fr);
        }
    }

    @media(max-width: 800px) {
        .transaction-page {
            min-height: 0;
        }

        .transaction-grid {
            grid-template-columns: 1fr;
        }

        .transaction-heading {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media(max-width: 520px) {
        .service-grid {
            grid-template-columns: 1fr;
        }

        .service-grid.has-odd-last>.service-choice:last-child {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')


<div class="transaction-page">

    {{-- HEADER --}}
    <div class="transaction-heading">
        <div>
            <p class="mb-1 text-[10px] text-slate-400">
                Customer Portal / Pesanan
            </p>

            <h1 class="text-xl font-bold text-[#1d3557] md:text-2xl">
                Buat Pesanan Baru
            </h1>

            <p class="mt-1 text-xs text-slate-500">
                Pilih Reguler atau Self Service untuk membuat pesanan.
            </p>
        </div>

        <a href="{{ route('customer.dashboard') }}"
            class="text-xs font-semibold text-[#315b99] hover:underline">
            <i class="fa-solid fa-arrow-left mr-1"></i>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- ERROR VALIDASI --}}
    @if($errors->any())
    <div class="mb-3 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
        <strong>Periksa kembali data pesanan:</strong>

        <ul class="mt-1 list-inside list-disc">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- FORM TRANSAKSI --}}
    <form action="{{ route('customer.transactions.store') }}"
        method="POST"
        id="transactionForm">

        @csrf

        <input type="hidden"
            name="service_type"
            id="serviceType"
            value="{{ $selectedType }}">

        <input type="hidden"
            name="service_id"
            id="serviceId"
            value="{{ $selectedId }}">

        {{-- PILIH JENIS LAYANAN --}}
        <section class="ls-card mb-3 flex flex-wrap items-center justify-between gap-3 px-4 py-3">

            <div>
                <h2 class="text-sm font-semibold">
                    Pilih Jenis Layanan
                </h2>

                <p class="mt-1 text-[10px] text-slate-500">
                    Reguler: Laundry Drop Off.
                    Self Service: Menggunakan mesin sendiri.
                </p>
            </div>

            <div class="type-switch">
                <button type="button" id="regularButton">
                    <i class="fa-solid fa-shirt mr-1"></i>
                    Reguler
                </button>

                <button type="button" id="selfButton">
                    <i class="fa-solid fa-soap mr-1"></i>
                    Self Service
                </button>
            </div>

        </section>

        <div class="transaction-grid">

            {{-- KOLOM KIRI --}}
            <section class="ls-card p-4 md:p-5">

                <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 id="formTitle" class="text-base font-semibold">
                            Form Laundry Reguler
                        </h2>

                        <p id="formDescription"
                            class="mt-1 text-[10px] text-slate-500">
                            Titipkan cucian kepada petugas Laundry Station.
                        </p>
                    </div>

                    <span id="typeBadge" class="ls-badge">
                        REGULER
                    </span>
                </div>

                {{-- LAYANAN REGULER --}}
                <div id="regularServices">

                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-semibold">
                            1. Pilih Paket Layanan
                        </h3>

                        <span class="text-[10px] text-slate-400">
                            Harga sesuai daftar layanan
                        </span>
                    </div>

                    <div class="service-grid {{ $regularServices->count() > 1 && $regularServices->count() % 2 === 1 ? 'has-odd-last' : '' }}">

                        @forelse($regularServices as $service)

                        @php
                        $perKg = strtolower(trim($service->name))
                        === 'setrika per kg';
                        @endphp

                        <button type="button"
                            class="service-choice"
                            data-id="{{ $service->id }}"
                            data-name="{{ $service->name }}"
                            data-price="{{ (float) $service->price }}"
                            data-type="regular"
                            data-perkg="{{ $perKg ? 1 : 0 }}">

                            <span class="flex min-w-0 items-center gap-3">
                                <span class="dot"></span>

                                <span class="min-w-0">
                                    <strong class="block truncate text-xs">
                                        {{ $service->name }}
                                    </strong>

                                    <small class="mt-1 block text-[9px] text-slate-400">
                                        {{ $perKg
                                                ? 'Harga dihitung per kg'
                                                : 'Paket standar maksimal 8 kg'
                                            }}
                                    </small>
                                </span>
                            </span>

                            <strong class="whitespace-nowrap text-xs text-[#315b99]">
                                Rp{{ number_format((float) $service->price, 0, ',', '.') }}
                            </strong>

                        </button>

                        @empty

                        <p class="col-span-2 rounded-lg bg-slate-50 p-4 text-xs text-slate-400">
                            Belum ada layanan Reguler yang aktif.
                        </p>

                        @endforelse

                    </div>
                </div>

                {{-- LAYANAN SELF SERVICE --}}
                <div id="selfServices" class="hidden">

                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-semibold">
                            1. Pilih Layanan Self Service
                        </h3>

                        <span class="text-[10px] text-slate-400">
                            Harga per penggunaan
                        </span>
                    </div>

                    <div class="service-grid {{ $selfServices->count() > 1 && $selfServices->count() % 2 === 1 ? 'has-odd-last' : '' }}">

                        @forelse($selfServices as $service)

                        @php
                        $normalizedName = mb_strtolower(
                        trim(preg_replace('/\s+/', ' ', $service->name))
                        );

                        $queueFlow = match ($normalizedName) {
                        'cuci saja', 'cuci saja (basah)', 'cuci basah' => 'washer',
                        'kering saja' => 'dryer',
                        'cuci kering', 'cuci + kering', 'cuci dan kering' => 'washer-dryer',
                        default => 'unknown',
                        };

                        $flowLabel = match ($queueFlow) {
                        'washer' => 'Menggunakan Washer',
                        'dryer' => 'Menggunakan Dryer',
                        'washer-dryer' => 'Washer kemudian Dryer',
                        default => 'Layanan belum dikenali',
                        };
                        @endphp

                        <button type="button"
                            class="service-choice"
                            data-id="{{ $service->id }}"
                            data-name="{{ $service->name }}"
                            data-price="{{ (float) $service->price }}"
                            data-type="coin"
                            data-perkg="0"
                            data-flow="{{ $queueFlow }}">

                            <span class="flex min-w-0 items-center gap-3">
                                <span class="dot"></span>

                                <span class="min-w-0">
                                    <strong class="block truncate text-xs">
                                        {{ $service->name }}
                                    </strong>

                                    <small class="mt-1 block text-[9px] text-slate-400">
                                        {{ $flowLabel }}
                                    </small>
                                </span>
                            </span>

                            <strong class="whitespace-nowrap text-xs text-[#315b99]">
                                Rp{{ number_format((float) $service->price, 0, ',', '.') }}
                            </strong>

                        </button>

                        @empty

                        <p class="col-span-2 rounded-lg bg-slate-50 p-4 text-xs text-slate-400">
                            Belum ada layanan Self Service yang aktif.
                        </p>

                        @endforelse

                    </div>
                </div>

                {{-- BERAT CUCIAN --}}
                <div class="mt-4">

                    <label for="weight"
                        id="weightLabel"
                        class="mb-1.5 block text-xs font-semibold">
                        2. Perkiraan Berat (kg)
                    </label>

                    <input type="number"
                        name="weight"
                        id="weight"
                        class="ls-input max-w-[360px]"
                        min="0.1"
                        max="100"
                        step="0.01"
                        value="{{ old('weight', 8) }}"
                        required>

                    <p id="weightHelp"
                        class="mt-1 text-[9px] text-slate-400">
                        Paket Reguler dihitung per kelipatan 8 kg.
                    </p>

                    <p id="selfWeightWarning" class="weight-warning">
                        <i class="fa-solid fa-circle-exclamation mr-1"></i>
                        Self Service maksimal 8 kg untuk satu kali penggunaan.
                        Silakan kurangi berat cucian.
                    </p>

                </div>

                {{-- INFORMASI LAYANAN --}}
                <div class="info-box mt-3">

                    <div class="info-icon">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>

                    <div>
                        <strong class="block text-[11px] text-[#315b99]">
                            Informasi Layanan
                        </strong>

                        <p id="serviceInformation"
                            class="mt-1 text-[9px] leading-relaxed text-slate-600">
                            Reguler menggunakan paket standar maksimal 8 kg.
                            Berat aktual akan dikonfirmasi kasir saat Drop Off.
                        </p>
                    </div>

                </div>

                {{-- CATATAN --}}
                <div class="mt-3">

                    <label for="notes"
                        class="mb-1.5 block text-xs font-semibold">
                        Catatan untuk Petugas
                        <span class="font-normal text-slate-400">
                            (Opsional)
                        </span>
                    </label>

                    <textarea name="notes"
                        id="notes"
                        rows="2"
                        maxlength="1000"
                        class="ls-input resize-none"
                        placeholder="Contoh: Pisahkan pakaian putih atau terdapat noda pada bagian kerah...">{{ old('notes') }}</textarea>

                </div>

            </section>

            {{-- KOLOM KANAN --}}
            <aside class="ls-card p-4 md:p-5">

                <h2 class="text-base font-semibold">
                    Ringkasan Pesanan
                </h2>

                <p class="mt-1 border-b border-slate-100 pb-3 text-[10px] text-slate-400">
                    Periksa kembali pesanan sebelum melanjutkan.
                </p>

                {{-- DETAIL PESANAN --}}
                <div class="mt-3">

                    <div class="summary-row">
                        <span class="text-slate-500">Pelanggan</span>

                        <strong>{{ $user->name }}</strong>
                    </div>

                    <div class="summary-row">
                        <span class="text-slate-500">Jenis Layanan</span>

                        <strong id="summaryType" class="text-[#315b99]">
                            Reguler
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span class="text-slate-500">Layanan</span>

                        <strong id="summaryService"
                            class="max-w-[60%] text-right">
                            {{ $selectedService?->name ?? 'Belum dipilih' }}
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span class="text-slate-500">
                            Berat / Penggunaan
                        </span>

                        <strong id="summaryWeight">8 kg</strong>
                    </div>

                </div>

                {{-- VOUCHER REWARD STAMP --}}
                @if($freeWashBalance > 0)
                <div id="freeWashRewardOption" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                    <label class="flex cursor-pointer items-start gap-2 text-xs font-semibold text-emerald-900">
                        <input type="checkbox"
                            name="use_reward"
                            id="useFreeWash"
                            value="1"
                            class="mt-0.5"
                            @checked($rewardChecked)>
                        <span>Gunakan 1 reward gratis untuk Self Service Cuci Saja</span>
                    </label>
                    <p id="freeWashRewardHelp" class="mt-1 pl-5 text-[9px] leading-relaxed text-emerald-800">
                        Saldo reward tersedia: {{ $freeWashBalance }}. Pilih layanan Self Service Cuci Saja untuk menggunakannya.
                    </p>
                </div>
                @endif

                {{-- METODE PEMBAYARAN --}}
                <div class="mt-3 border-t border-slate-100 pt-3">

                    <label class="mb-2 block text-xs font-semibold">
                        Metode Pembayaran
                    </label>

                    <div class="flex items-center justify-between rounded-xl border border-[#dfe8f4] bg-[#f8faff] p-3">

                        <div class="flex items-center gap-3">

                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-[#315b99]">
                                <i class="fa-solid fa-money-bill-wave text-lg"></i>
                            </div>

                            <div>
                                <strong id="paymentMethodName" class="block text-xs text-[#183153]">
                                    Tunai (Cash)
                                </strong>

                                <span id="paymentMethodDescription" class="text-[10px] text-slate-400">
                                    Pembayaran langsung di kasir
                                </span>
                            </div>

                        </div>

                        <span class="ls-badge">Aktif</span>

                    </div>

                    <p id="paymentHelp"
                        class="mt-2 text-[9px] leading-relaxed text-slate-400">
                        Pembayaran dilakukan secara tunai dan dikonfirmasi
                        oleh pegawai sesuai tahapan pesanan.
                    </p>

                </div>

                {{-- TOTAL ESTIMASI --}}
                <div class="mt-4 rounded-xl bg-[#eef5ff] p-3">

                    <div class="flex items-center justify-between gap-2">

                        <span class="text-xs text-slate-500">
                            Total Estimasi
                        </span>

                        <strong id="summaryTotal"
                            class="text-lg text-[#315b99]">
                            Rp0
                        </strong>

                    </div>

                    <p id="calculationNote"
                        class="mt-1 text-[9px] text-slate-500">
                        Pilih layanan untuk menghitung estimasi.
                    </p>

                </div>

                {{-- SUBMIT --}}
                <button type="submit"
                    id="submitButton"
                    class="ls-button mt-4 w-full"
                    disabled>

                    Buat Pesanan Sekarang

                    <i class="fa-solid fa-arrow-right"></i>

                </button>

                <p class="mt-3 text-[9px] leading-relaxed text-slate-400">
                    <i class="fa-solid fa-shield-halved mr-1 text-green-600"></i>
                    Total akhir mengikuti validasi berat dan layanan oleh petugas.
                    Sistem menghitung ulang harga saat pesanan disimpan.
                </p>

            </aside>

        </div>

    </form>

</div>

@endsection

@push('scripts')
<script>
    (() => {

        const regularButton = document.getElementById('regularButton');
        const selfButton = document.getElementById('selfButton');

        const regularBox = document.getElementById('regularServices');
        const selfBox = document.getElementById('selfServices');

        const typeInput = document.getElementById('serviceType');
        const idInput = document.getElementById('serviceId');

        const weight = document.getElementById('weight');
        const form = document.getElementById('transactionForm');
        const submit = document.getElementById('submitButton');

        const warning = document.getElementById('selfWeightWarning');
        const useFreeWash = document.getElementById('useFreeWash');
        const freeWashRewardHelp = document.getElementById('freeWashRewardHelp');

        const el = id => document.getElementById(id);

        let type = typeInput.value === 'coin' ? 'coin' : 'regular';
        let selected = null;

        // ==========================================
        // FORMAT RUPIAH
        // ==========================================

        const money = value => new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(Math.max(0, value || 0));

        // ==========================================
        // KARTU LAYANAN AKTIF
        // ==========================================

        const visibleCards = () => {
            const box = type === 'coin' ? selfBox : regularBox;

            return [...box.querySelectorAll('.service-choice')];
        };

        // ==========================================
        // PILIH LAYANAN
        // ==========================================

        function selectService(card) {

            selected = card;

            idInput.value = card?.dataset.id || '';

            document.querySelectorAll('.service-choice').forEach(el => {
                el.classList.toggle('selected', el === card);
            });

            update();
        }

        // ==========================================
        // INFORMASI ALUR SELF SERVICE
        // ==========================================

        function getFlowInformation(flow) {

            const information = {

                washer: 'Layanan Cuci Saja menggunakan mesin Washer. Sistem membuat satu antrean Washer. Ketika mesin tersedia, pelanggan akan dipanggil untuk konfirmasi pembayaran dan mengambil koin di kasir.',

                dryer: 'Layanan Kering Saja menggunakan mesin Dryer. Sistem membuat satu antrean Dryer. Ketika mesin tersedia, pelanggan akan dipanggil untuk konfirmasi pembayaran dan mengambil koin di kasir.',

                'washer-dryer': 'Layanan Cuci Kering menggunakan dua tahap mesin. Sistem membuat antrean Washer terlebih dahulu. Setelah proses Washer selesai, sistem otomatis membuat antrean Dryer untuk transaksi yang sama. Pelanggan tidak perlu membuat transaksi baru.',

                unknown: 'Nama layanan Self Service belum dikenali. Silakan hubungi petugas.'
            };

            return information[flow] || information.unknown;
        }

        // ==========================================
        // MEMPERBARUI RINGKASAN
        // ==========================================

        function update() {

            const isSelf = type === 'coin';

            const isPerKg = selected?.dataset.perkg === '1';

            const rawWeight = weight.value;

            const kg = Number(rawWeight || 0);

            const price = Number(selected?.dataset.price || 0);

            const flow = selected?.dataset.flow || 'unknown';

            const validFlows = [
                'washer',
                'dryer',
                'washer-dryer'
            ];

            const hasValidFlow = !isSelf || validFlows.includes(flow);

            const hasValidWeight =
                rawWeight !== '' &&
                Number.isFinite(kg) &&
                kg >= 0.1;

            let total = 0;

            let note = 'Pilih layanan untuk menghitung estimasi.';

            // ======================================
            // RINGKASAN DASAR
            // ======================================

            el('summaryType').textContent =
                isSelf ? 'Self Service' : 'Reguler';

            el('summaryService').textContent =
                selected?.dataset.name || 'Belum dipilih';

            // ======================================
            // SELF SERVICE
            // ======================================

            if (isSelf) {

                weight.max = '8';

                el('weightLabel').textContent =
                    '2. Berat Cucian (kg)';

                el('weightHelp').textContent =
                    'Berat otomatis 8 kg dan dapat dikurangi. Maksimal 8 kg untuk satu penggunaan.';

                warning.classList.toggle('show', kg > 8);

                el('serviceInformation').textContent =
                    getFlowInformation(flow);

                el('summaryWeight').textContent =
                    kg > 0 ? `${kg} kg · 1 penggunaan` : '1 penggunaan';

                total = price;

                note = 'Harga untuk satu kali penggunaan mesin.';

                el('paymentHelp').textContent =
                    'Pembayaran diverifikasi pegawai setelah antrean dipanggil. Pelanggan harus datang ke kasir dalam waktu maksimal 5 menit untuk konfirmasi pembayaran dan mengambil koin.';

            }

            // ======================================
            // SETRIKA PER KG
            // ======================================
            else if (isPerKg) {

                weight.max = '100';

                warning.classList.remove('show');

                el('weightLabel').textContent =
                    '2. Perkiraan Berat (kg)';

                el('weightHelp').textContent =
                    'Harga Setrika Per Kg dikalikan berat yang dimasukkan.';

                el('serviceInformation').textContent =
                    'Layanan Setrika Per Kg dihitung berdasarkan berat per kg. Berat aktual akan divalidasi kasir saat Drop Off.';

                el('summaryWeight').textContent =
                    `${kg || 0} kg`;

                total = price * kg;

                note = `${money(price)} × ${kg || 0} kg`;

                el('paymentHelp').textContent =
                    'Pembayaran dilakukan saat Drop Off dan dikonfirmasi kasir bersamaan dengan verifikasi berat aktual.';

            }

            // ======================================
            // PAKET REGULER
            // ======================================
            else {

                weight.max = '100';

                warning.classList.remove('show');

                el('weightLabel').textContent =
                    '2. Perkiraan Berat (kg)';

                el('weightHelp').textContent =
                    'Paket Reguler maksimal 8 kg per paket. Lebih dari 8 kg dihitung ke paket berikutnya.';

                el('serviceInformation').textContent =
                    'Paket Reguler menggunakan standar maksimal 8 kg. Berat 1–8 kg dihitung 1 paket, 8,1–16 kg dihitung 2 paket, dan seterusnya. Berat aktual akan divalidasi kasir saat Drop Off.';

                const packages = kg > 0 ? Math.ceil(kg / 8) : 0;

                el('summaryWeight').textContent =
                    `${kg || 0} kg · ${packages} paket`;

                total = price * packages;

                note = `${packages} paket × ${money(price)} (maksimal 8 kg/paket)`;

                el('paymentHelp').textContent =
                    'Pembayaran dilakukan saat Drop Off dan dikonfirmasi kasir bersamaan dengan verifikasi berat aktual.';

            }

            // ======================================
            // REWARD GRATIS: KHUSUS SELF SERVICE CUCI SAJA
            // ======================================

            const normalizedServiceName = (selected?.dataset.name || '')
                .toLowerCase()
                .replace(/\s+/g, ' ')
                .trim();

            const isFreeWashEligible = isSelf && [
                'cuci saja',
                'cuci saja (basah)',
                'cuci basah'
            ].includes(normalizedServiceName);

            if (useFreeWash) {
                useFreeWash.disabled = !isFreeWashEligible;

                if (!isFreeWashEligible) {
                    useFreeWash.checked = false;
                }

                if (freeWashRewardHelp) {
                    freeWashRewardHelp.textContent = isFreeWashEligible ?
                        'Centang untuk menggunakan satu voucher. Total layanan Cuci Saja menjadi gratis.' :
                        'Reward hanya berlaku untuk layanan Self Service Cuci Saja.';
                }
            }

            if (useFreeWash?.checked && isFreeWashEligible) {
                total = 0;
                note = 'Menggunakan 1 voucher reward · Self Service Cuci Saja gratis.';
                el('paymentMethodName').textContent = 'Reward Stamp (Gratis)';
                el('paymentMethodDescription').textContent = 'Tidak perlu pembayaran tunai';
                el('paymentHelp').textContent = 'Satu voucher reward digunakan untuk transaksi ini. Pegawai tetap akan memanggil antrean dan memverifikasi berat aktual.';
            } else {
                el('paymentMethodName').textContent = 'Tunai (Cash)';
                el('paymentMethodDescription').textContent = 'Pembayaran langsung di kasir';
            }

            // ======================================
            // TOTAL DAN KETERANGAN
            // ======================================

            el('summaryTotal').textContent = money(total);

            el('calculationNote').textContent = note;

            // ======================================
            // VALIDASI BERAT SELF SERVICE
            // ======================================

            const overLimit = isSelf && kg > 8;

            weight.setCustomValidity(
                overLimit ?
                'Self Service maksimal 8 kg untuk satu penggunaan.' :
                ''
            );

            // ======================================
            // VALIDASI NAMA LAYANAN
            // ======================================

            if (isSelf && selected && !hasValidFlow) {

                el('serviceInformation').textContent =
                    'Nama layanan tidak dikenali. Periksa nama layanan pada pengaturan layanan.';

            }

            // ======================================
            // TOMBOL SUBMIT
            // ======================================

            submit.disabled = !selected ||
                !hasValidWeight ||
                overLimit ||
                !hasValidFlow;

            submit.title = overLimit ?
                'Self Service maksimal 8 kg per transaksi.' :
                (!hasValidFlow ?
                    'Nama layanan Self Service tidak dikenali.' :
                    '');

        }

        // ==========================================
        // MENGUBAH JENIS LAYANAN
        // ==========================================

        function changeType(nextType) {

            type = nextType;

            typeInput.value = nextType;

            const isSelf = nextType === 'coin';

            regularBox.classList.toggle('hidden', isSelf);

            selfBox.classList.toggle('hidden', !isSelf);

            regularButton.classList.toggle('active', !isSelf);

            selfButton.classList.toggle('active', isSelf);

            el('formTitle').textContent =
                isSelf ? 'Form Self Service' : 'Form Laundry Reguler';

            el('formDescription').textContent =
                isSelf ?
                'Pilih layanan untuk menggunakan mesin laundry sendiri.' :
                'Titipkan cucian kepada petugas Laundry Station.';

            el('typeBadge').textContent =
                isSelf ? 'SELF SERVICE' : 'REGULER';

            const cards = visibleCards();

            const existing = cards.find(card =>
                card.dataset.id === idInput.value
            );

            selectService(existing || cards[0] || null);
        }

        // ==========================================
        // EVENT KLIK KARTU LAYANAN
        // ==========================================

        document.querySelectorAll('.service-choice').forEach(card => {

            card.addEventListener('click', () => {

                if (card.dataset.type !== type) return;

                selectService(card);

            });

        });

        // ==========================================
        // EVENT TOMBOL JENIS LAYANAN
        // ==========================================

        regularButton.addEventListener('click', () => {
            changeType('regular');
        });

        selfButton.addEventListener('click', () => {
            changeType('coin');
        });

        // ==========================================
        // PERUBAHAN BERAT DAN PENGGUNAAN REWARD
        // ==========================================

        weight.addEventListener('input', update);

        if (useFreeWash) {
            useFreeWash.addEventListener('change', update);
        }

        // ==========================================
        // VALIDASI SEBELUM SUBMIT
        // ==========================================

        form.addEventListener('submit', event => {

            const kg = Number(weight.value || 0);

            if (!selected) {

                event.preventDefault();

                alert('Silakan pilih layanan terlebih dahulu.');

                return;
            }

            if (kg < 0.1 || !Number.isFinite(kg)) {

                event.preventDefault();

                alert('Masukkan berat cucian minimal 0,1 kg.');

                return;
            }

            if (type === 'coin' && kg > 8) {

                event.preventDefault();

                alert('Self Service maksimal 8 kg untuk satu transaksi.');

                return;
            }

            if (type === 'coin' &&
                !['washer', 'dryer', 'washer-dryer'].includes(selected.dataset.flow)) {

                event.preventDefault();

                alert('Nama layanan Self Service tidak dikenali.');

                return;
            }

            // Mencegah submit berulang.
            submit.disabled = true;

            submit.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Memproses Pesanan...';

        });

        // ==========================================
        // INISIALISASI
        // ==========================================

        changeType(type);

        update();

    })();
</script>
@endpush