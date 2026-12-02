<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | Laundry Station</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f1f5f9; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-lg bg-white rounded-[26px] shadow-xl p-8 sm:p-10 text-center">
    <img src="{{ asset('images/logo.png') }}" class="w-32 mx-auto mb-6" alt="Laundry Station Logo">

    @if($status === 'success')
        <div class="w-16 h-16 mx-auto mb-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    @else
        <div class="w-16 h-16 mx-auto mb-5 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-2xl">
            <i class="fa-solid fa-circle-xmark"></i>
        </div>
    @endif

    <h1 class="text-2xl font-extrabold text-gray-800 mb-3">{{ $title }}</h1>
    <p class="text-sm text-gray-600 leading-relaxed mb-6">{{ $message }}</p>

    @if(!empty($showResend) && $showResend)
        <form method="POST" action="{{ route('verification.resend') }}" class="mb-5 text-left space-y-3">
            @csrf
            <input
                type="email"
                name="email"
                value="{{ old('email', $email) }}"
                placeholder="Masukkan email Anda untuk kirim ulang"
                required
                class="w-full px-4 py-3 rounded-xl bg-gray-100 border border-gray-200 outline-none text-sm">
            <button type="submit"
                class="w-full bg-[#345a97] hover:bg-[#294a80] text-white py-3 rounded-xl font-bold text-sm transition">
                <i class="fa-solid fa-paper-plane mr-2"></i> Kirim Ulang Link Verifikasi
            </button>
        </form>
    @endif

    <div class="flex flex-wrap justify-center gap-3">
        @auth
            @php
                $dashboardRoute = match (auth()->user()->role) {
                    'owner' => route('owner.dashboard'),
                    'cashier' => route('cashier.dashboard'),
                    default => route('customer.dashboard'),
                };
            @endphp
            <a href="{{ $dashboardRoute }}"
                class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#345a97] hover:bg-[#294a80] text-white font-semibold text-sm">
                Kembali ke Dashboard
            </a>
        @else
            <a href="{{ route('login') }}"
                class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#345a97] hover:bg-[#294a80] text-white font-semibold text-sm">
                Ke Halaman Login
            </a>
        @endauth
    </div>
</div>
</body>
</html>
