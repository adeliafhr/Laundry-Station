<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password | Laundry Station</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f1f5f9; }
        .form-input { transition: all .25s ease; }
        .form-input:focus { background: white; border-color: #6d8fbe; box-shadow: 0 0 0 4px rgba(109,143,190,.15); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">
<div class="flex w-full max-w-5xl bg-white shadow-2xl rounded-[30px] overflow-hidden">
    <section class="hidden md:flex md:w-5/12 bg-[#6d8fbe] text-white p-10 relative overflow-hidden flex-col">
        <div class="absolute w-72 h-72 bg-white opacity-10 rounded-full -top-28 -left-20"></div>
        <div class="relative z-10">
            <img src="{{ asset('images/logo.png') }}" class="w-36 mx-auto mb-8" alt="Laundry Station Logo">
            <span class="text-xs font-semibold tracking-[3px] text-blue-100 uppercase">Pemulihan Akun</span>
            <h1 class="text-2xl font-extrabold leading-tight mt-3 mb-4">Reset password melalui email.</h1>
            <p class="text-sm leading-7 text-blue-50">
                Masukkan alamat email akun Customer, Pegawai, atau Owner Anda. Kami akan mengirimkan link reset password ke email tersebut.
            </p>
        </div>
        <div class="relative z-10 mt-auto pt-8 text-xs text-blue-100">
            © {{ date('Y') }} Laundry Station. All rights reserved.
        </div>
    </section>

    <section class="w-full md:w-7/12 flex justify-center items-center bg-white p-7 sm:p-12">
        <div class="w-full max-w-md">
            <div class="md:hidden text-center mb-6">
                <img src="{{ asset('images/logo.png') }}" class="w-28 mx-auto mb-2" alt="Logo">
            </div>

            <div class="mb-6">
                <span class="text-xs text-[#345a97] font-bold tracking-wider uppercase">Lupa Password</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-800 mt-1 mb-2">Kirim Link Reset Password</h2>
                <p class="text-sm text-gray-500">
                    Berlaku untuk akun Customer, Pegawai, maupun Owner yang memiliki email aktif.
                </p>
            </div>

            @if(session('status'))
                <div class="mb-5 p-4 rounded-xl bg-green-50 text-green-700 text-sm flex gap-3 items-start">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-red-50 text-red-600 text-sm space-y-2">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                    @if(session('pending_verification_email'))
                        <a href="{{ route('verification.notice') }}" class="inline-block text-[#345a97] font-semibold underline">
                            Kirim ulang verifikasi email
                        </a>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block mb-2 font-semibold text-gray-700 text-sm">Alamat Email</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            required
                            autofocus
                            class="form-input w-full pl-11 pr-4 py-3.5 rounded-xl bg-gray-100 border border-transparent outline-none text-sm">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-[#345a97] hover:bg-[#294a80] text-white py-3.5 rounded-xl font-bold text-sm shadow-lg shadow-blue-100 transition">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Kirim Link Reset Password
                </button>
            </form>

            <div class="mt-6 text-center text-sm">
                <a href="{{ route('login') }}" class="text-[#345a97] font-semibold hover:underline">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Login
                </a>
            </div>
        </div>
    </section>
</div>
</body>
</html>
