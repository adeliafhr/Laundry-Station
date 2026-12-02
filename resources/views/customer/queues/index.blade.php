@extends('customer.layout.app')

@section('title', 'Antrean Digital')

@section('content')

@php
/*
|--------------------------------------------------------------------------
| STATUS ANTREAN
|--------------------------------------------------------------------------
| waiting : Menunggu mesin tersedia.
| called : Mesin direservasi, menunggu konfirmasi pegawai.
| in_progress : Mesin sedang digunakan.
| completed : Tahap penggunaan mesin selesai.
| skipped : Antrean dilewati.
*/

$statusLabels = [
'waiting' => 'Menunggu',
'called' => 'Dipanggil',
'in_progress' => 'Sedang Diproses',
'completed' => 'Selesai',
'skipped' => 'Dilewati',
];

$statusColors = [
'waiting' => 'bg-amber-50 text-amber-700',
'called' => 'bg-blue-50 text-blue-700',
'in_progress' => 'bg-sky-50 text-sky-700',
'completed' => 'bg-emerald-50 text-emerald-700',
'skipped' => 'bg-red-50 text-red-700',
];

$stages = [
'washer' => [
'label' => 'Mesin Cuci',
'icon' => 'fa-soap',
'description' => 'Tahap pencucian menggunakan mesin Washer.',
],
'dryer' => [
'label' => 'Mesin Pengering',
'icon' => 'fa-wind',
'description' => 'Tahap pengeringan menggunakan mesin Dryer.',
],
];
@endphp

{{-- HEADER --}}
<div class="mb-6">

    <p class="text-[10px] text-slate-400">
        Customer Portal / Antrean
    </p>

    <h1 class="mt-1 text-2xl font-bold text-[#1d3557]">
        Antrean Digital
    </h1>

    <p class="mt-1 text-xs text-slate-500">
        Pantau antrean, pemanggilan, dan proses penggunaan mesin Anda.
    </p>

</div>


{{-- STATISTIK --}}
<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">

    @foreach([
    [
    'label' => 'Total Antrean',
    'value' => $statistics['total'] ?? 0,
    'icon' => 'fa-list-ol',
    ],
    [
    'label' => 'Menunggu',
    'value' => $statistics['waiting'] ?? 0,
    'icon' => 'fa-clock',
    ],
    [
    'label' => 'Dipanggil',
    'value' => $statistics['called'] ?? 0,
    'icon' => 'fa-bell',
    ],
    [
    'label' => 'Diproses',
    'value' => $statistics['processing'] ?? 0,
    'icon' => 'fa-gears',
    ],
    [
    'label' => 'Selesai',
    'value' => $statistics['completed'] ?? 0,
    'icon' => 'fa-check-double',
    ],
    [
    'label' => 'Dilewati',
    'value' => $statistics['skipped'] ?? 0,
    'icon' => 'fa-circle-xmark',
    ],
    ] as $stat)

    <div class="ls-card p-4">

        <div class="flex items-center justify-between">

            <span class="text-[10px] text-slate-500">
                {{ $stat['label'] }}
            </span>

            <i class="fa-solid {{ $stat['icon'] }} text-sm text-[#315b99]"></i>

        </div>

        <p class="mt-3 text-2xl font-bold text-[#1d3557]">
            {{ $stat['value'] }}
        </p>

    </div>

    @endforeach

</div>


{{-- ANTREAN AKTIF --}}
<div class="mb-6">

    <div class="mb-4">

        <h2 class="text-base font-semibold text-[#1d3557]">
            Antrean Aktif Saya
        </h2>

        <p class="mt-1 text-[11px] text-slate-500">
            Pantau perkembangan antrean Washer dan Dryer.
        </p>

    </div>


    {{-- BELUM ADA ANTREAN AKTIF --}}
    @if($activeQueues->isEmpty())

    <div class="mb-4 rounded-xl border border-blue-100 bg-blue-50 p-4">

        <div class="flex items-start gap-3">

            <i class="fa-solid fa-circle-info mt-1 text-blue-600"></i>

            <div>

                <p class="text-xs font-semibold text-blue-800">
                    Belum Ada Antrean Aktif
                </p>

                <p class="mt-1 text-[11px] text-blue-700">
                    Antrean Anda akan muncul setelah transaksi Self Service dibuat.
                </p>

                <a href="{{ route('customer.transactions.create') }}"
                    class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-blue-800 hover:underline">

                    <i class="fa-solid fa-plus"></i>
                    Buat Transaksi

                </a>

            </div>

        </div>

    </div>

    @endif


    {{-- KARTU WASHER DAN DRYER --}}
    <div class="grid gap-4 lg:grid-cols-2">

        @foreach($stages as $stage => $config)

        @php
        $stageQueues = $activeQueues->where('stage', $stage);
        @endphp

        <section class="ls-card overflow-hidden">

            {{-- HEADER TAHAP --}}
            <div class="flex items-center gap-3 border-b border-slate-100 p-4">

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-[#315b99]">

                    <i class="fa-solid {{ $config['icon'] }}"></i>

                </div>

                <div>

                    <h3 class="text-sm font-semibold text-[#1d3557]">
                        {{ $config['label'] }}
                    </h3>

                    <p class="text-[10px] text-slate-400">
                        {{ $config['description'] }}
                    </p>

                </div>

                <span class="ml-auto whitespace-nowrap rounded-full bg-blue-50 px-3 py-1 text-[10px] font-semibold text-[#315b99]">

                    {{ $stageQueues->count() }} Antrean

                </span>

            </div>


            {{-- DAFTAR ANTREAN --}}
            <div class="space-y-3 p-4">

                @forelse($stageQueues as $queue)

                @php
                $status = $queue->status;

                $statusLabel = $statusLabels[$status]
                ?? ucfirst(str_replace('_', ' ', $status));

                $statusColor = $statusColors[$status]
                ?? 'bg-slate-100 text-slate-600';
                @endphp

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">

                    {{-- NOMOR DAN STATUS --}}
                    <div class="flex flex-wrap items-start justify-between gap-3">

                        <div>

                            <p class="text-[10px] text-slate-400">
                                Nomor Antrean
                            </p>

                            <h4 class="mt-1 text-xl font-bold text-[#315b99]">
                                #{{ $queue->queue_number }}
                            </h4>

                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $queue->transaction?->transaction_code ?? '-' }}
                            </p>

                        </div>

                        <span class="rounded-full px-3 py-1.5 text-[10px] font-semibold {{ $statusColor }}">

                            {{ $statusLabel }}

                        </span>

                    </div>


                    {{-- INFORMASI TRANSAKSI --}}
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-3">

                        <div>

                            <p class="text-[10px] text-slate-400">
                                Layanan
                            </p>

                            <p class="mt-1 text-xs font-semibold text-slate-700">
                                {{ $queue->transaction?->service?->name ?? '-' }}
                            </p>

                        </div>

                        <div>

                            <p class="text-[10px] text-slate-400">
                                Mesin
                            </p>

                            <p class="mt-1 text-xs font-semibold text-slate-700">
                                {{ $queue->machine?->machine_code ?? 'Menunggu alokasi' }}
                            </p>

                        </div>

                    </div>


                    {{-- KETERANGAN STATUS --}}
                    <div class="mt-3 rounded-lg bg-white p-3">

                        {{-- WAITING --}}
                        @if($status === 'waiting')

                        <p class="text-[11px] text-amber-700">

                            <i class="fa-solid fa-clock mr-1"></i>

                            Anda sedang menunggu mesin tersedia.

                        </p>

                        @if($queue->stage === 'dryer')

                        <p class="mt-1 text-[10px] text-slate-500">
                            Antrean pengering akan dipanggil ketika mesin Dryer tersedia.
                        </p>

                        @endif


                        {{-- CALLED --}}
                        @elseif($status === 'called')

                        <p class="text-[11px] font-semibold text-blue-700">

                            <i class="fa-solid fa-bell mr-1"></i>

                            Antrean Anda telah dipanggil!

                        </p>

                        <p class="mt-1 text-[10px] text-slate-500">

                            Mesin sudah tersedia dan direservasi untuk Anda.

                            Silakan datang ke pegawai untuk memulai proses penggunaan mesin.

                        </p>

                        @if($queue->confirmation_deadline_at)

                        <div class="mt-2 rounded-lg bg-blue-50 p-2">

                            <p class="text-[10px] font-semibold text-blue-800">

                                <i class="fa-regular fa-clock mr-1"></i>

                                Batas konfirmasi pegawai:

                                {{ \Carbon\Carbon::parse($queue->confirmation_deadline_at)->format('H:i') }}
                                WIB

                            </p>

                            <p class="mt-1 text-[10px] text-blue-700">

                                Mesin direservasi maksimal 5 menit. Jika tidak dikonfirmasi, antrean dapat dilewati sesuai ketentuan layanan.

                            </p>

                        </div>

                        @endif


                        {{-- IN PROGRESS --}}
                        @elseif($status === 'in_progress')

                        <p class="text-[11px] font-semibold text-sky-700">

                            <i class="fa-solid fa-gears mr-1"></i>

                            Mesin sedang digunakan untuk memproses cucian Anda.

                        </p>

                        <p class="mt-1 text-[10px] text-slate-500">

                            Proses penggunaan mesin sedang berlangsung secara otomatis.

                        </p>


                        @endif

                    </div>

                </div>

                @empty

                {{-- EMPTY STATE PER TAHAP --}}
                <div class="py-8 text-center">

                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-50">

                        <i class="fa-solid {{ $config['icon'] }} text-xl text-slate-300"></i>

                    </div>

                    <p class="mt-3 text-xs font-semibold text-slate-600">

                        Belum Ada Antrean {{ $config['label'] }}

                    </p>

                    <p class="mt-1 text-[10px] text-slate-400">

                        Antrean tahap ini akan muncul sesuai proses transaksi Anda.

                    </p>

                </div>

                @endforelse

            </div>

        </section>

        @endforeach

    </div>

</div>


{{-- RIWAYAT ANTREAN --}}
<section class="ls-card overflow-hidden">

    <div class="border-b border-slate-100 p-5">

        <h2 class="text-base font-semibold text-[#1d3557]">
            Riwayat Antrean
        </h2>

        <p class="mt-1 text-[11px] text-slate-500">
            Seluruh catatan antrean transaksi Anda.
        </p>

    </div>


    {{-- FILTER --}}
    <form method="GET"
        action="{{ route('customer.queues.index') }}"
        class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">

        <div class="min-w-[150px] flex-1">

            <label class="mb-1 block text-[10px] font-semibold text-slate-500">
                Tanggal
            </label>

            <input type="date"
                name="date"
                value="{{ $date }}"
                class="ls-input">

        </div>


        <div class="min-w-[130px] flex-1">

            <label class="mb-1 block text-[10px] font-semibold text-slate-500">
                Tahap Mesin
            </label>

            <select name="stage" class="ls-input">

                <option value="">
                    Semua Tahap
                </option>

                <option value="washer" @selected(request('stage')==='washer' )>
                    Mesin Cuci
                </option>

                <option value="dryer" @selected(request('stage')==='dryer' )>
                    Mesin Pengering
                </option>

            </select>

        </div>


        <div class="min-w-[130px] flex-1">

            <label class="mb-1 block text-[10px] font-semibold text-slate-500">
                Status
            </label>

            <select name="status" class="ls-input">

                <option value="">
                    Semua Status
                </option>

                @foreach($statusLabels as $key => $label)

                <option value="{{ $key }}"
                    @selected(request('status')===$key)>

                    {{ $label }}

                </option>

                @endforeach

            </select>

        </div>


        <button type="submit" class="ls-button">

            <i class="fa-solid fa-filter"></i>

            Filter

        </button>


        <a href="{{ route('customer.queues.index') }}"
            class="ls-outline">

            Reset

        </a>

    </form>


    {{-- TABEL RIWAYAT --}}
    <div class="overflow-x-auto">

        <table class="w-full min-w-[650px] text-left">

            <thead class="bg-slate-50">

                <tr class="text-[10px] font-semibold text-slate-500">

                    <th class="px-5 py-4">Nomor</th>

                    <th class="px-5 py-4">Tahap</th>

                    <th class="px-5 py-4">Layanan</th>

                    <th class="px-5 py-4">Mesin</th>

                    <th class="px-5 py-4">Tanggal</th>

                    <th class="px-5 py-4">Status</th>

                </tr>

            </thead>


            <tbody class="divide-y divide-slate-100">

                @forelse($queues as $queue)

                @php
                $status = $queue->status;

                $statusLabel = $statusLabels[$status]
                ?? ucfirst(str_replace('_', ' ', $status));

                $statusColor = $statusColors[$status]
                ?? 'bg-slate-100 text-slate-600';
                @endphp

                <tr class="text-xs">

                    {{-- NOMOR --}}
                    <td class="px-5 py-4 font-semibold text-[#315b99]">

                        #{{ $queue->queue_number }}

                    </td>


                    {{-- TAHAP --}}
                    <td class="px-5 py-4 text-slate-600">

                        {{ $stages[$queue->stage]['label'] ?? ucfirst($queue->stage) }}

                    </td>


                    {{-- LAYANAN --}}
                    <td class="px-5 py-4 text-slate-600">

                        {{ $queue->transaction?->service?->name ?? '-' }}

                    </td>


                    {{-- MESIN --}}
                    <td class="px-5 py-4 text-slate-600">

                        {{ $queue->machine?->machine_code ?? '-' }}

                    </td>


                    {{-- TANGGAL --}}
                    <td class="px-5 py-4 text-slate-500">

                        {{ $queue->queue_date
                                ? \Carbon\Carbon::parse($queue->queue_date)->format('d M Y')
                                : '-' }}

                    </td>


                    {{-- STATUS --}}
                    <td class="px-5 py-4">

                        <span class="rounded-full px-3 py-1 text-[10px] font-semibold {{ $statusColor }}">

                            {{ $statusLabel }}

                        </span>

                    </td>

                </tr>

                @empty

                <tr>

                    <td colspan="6"
                        class="px-5 py-10 text-center text-xs text-slate-400">

                        <i class="fa-solid fa-inbox mb-2 block text-2xl"></i>

                        Belum ada riwayat antrean.

                    </td>

                </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- PAGINATION --}}
    @if($queues->hasPages())

    <div class="border-t border-slate-100 p-4">

        {{ $queues->links() }}

    </div>

    @endif

</section>

@endsection


{{-- AUTO REFRESH --}}
@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {

        setTimeout(function() {

            const activeElement = document.activeElement;

            const isEditing = activeElement && ['INPUT', 'SELECT', 'TEXTAREA'].includes(activeElement.tagName);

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