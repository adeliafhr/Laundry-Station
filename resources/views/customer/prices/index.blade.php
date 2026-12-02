@extends('customer.layout.app')

@section('title', 'Daftar Harga')

@section('content')

<div class="mb-5">
    <p class="text-[10px] text-slate-400">
        Customer Portal / Daftar Harga
    </p>

    <h1 class="text-2xl font-bold text-[#1d3557]">
        Daftar Harga Layanan
    </h1>

    <p class="mt-1 text-xs text-slate-500">
        Pilih layanan laundry sesuai kebutuhan Anda.
    </p>
</div>

{{-- REGULER --}}
<section class="ls-card mb-5 overflow-hidden">

    <div class="border-b border-slate-100 p-5">
        <h2 class="font-bold text-[#1d3557]">
            <i class="fa-solid fa-shirt mr-2"></i>
            Reguler / Drop Off
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            Layanan laundry yang diproses oleh pegawai.
        </p>
    </div>

    @forelse($regularServices as $service)

    <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5 last:border-0">

        <div>
            <p class="text-sm font-semibold text-slate-700">
                {{ $service->name }}
            </p>

            <p class="mt-1 text-[10px] text-slate-400">
                Layanan Reguler
            </p>
        </div>

        <p class="whitespace-nowrap text-sm font-bold text-[#315b99]">
            Rp{{ number_format((float) $service->price, 0, ',', '.') }}
        </p>

    </div>

    @empty

    <div class="p-6 text-center text-xs text-slate-400">
        Belum ada layanan Reguler yang tersedia.
    </div>

    @endforelse

</section>

{{-- SELF SERVICE --}}
<section class="ls-card mb-5 overflow-hidden">

    <div class="border-b border-slate-100 p-5">
        <h2 class="font-bold text-[#1d3557]">
            <i class="fa-solid fa-soap mr-2"></i>
            Self Service / Coin
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            Layanan menggunakan mesin laundry mandiri.
        </p>
    </div>

    @forelse($coinServices as $service)

    <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5 last:border-0">

        <div>
            <p class="text-sm font-semibold text-slate-700">
                {{ $service->name }}
            </p>

            <p class="mt-1 text-[10px] text-slate-400">
                Self Service
            </p>
        </div>

        <p class="whitespace-nowrap text-sm font-bold text-[#315b99]">
            Rp{{ number_format((float) $service->price, 0, ',', '.') }}
        </p>

    </div>

    @empty

    <div class="p-6 text-center text-xs text-slate-400">
        Belum ada layanan Self Service yang tersedia.
    </div>

    @endforelse

</section>

<div class="flex justify-start">
    <a href="{{ route('customer.dashboard') }}"
        class="rounded-lg bg-[#315b99] px-5 py-3 text-xs font-semibold text-white">
        <i class="fa-solid fa-arrow-left mr-2"></i>
        Kembali ke Dashboard
    </a>
</div>

@endsection