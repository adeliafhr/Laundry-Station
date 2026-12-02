@extends('owner.layout.app')

@section('title', 'Profil & Verifikasi Email Owner')
@section('page-title', 'Profil & Email Owner')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#1d3557]">Profil & Verifikasi Email Owner</h1>
            <p class="mt-1 text-xs text-slate-500">
                Perbarui alamat email aktif dan lakukan verifikasi agar akun Owner terlindungi dan dapat menggunakan fitur reset password melalui email.
            </p>
        </div>

        <a href="{{ route('owner.dashboard') }}"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-[#315b99] hover:bg-slate-50">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-700">
            <strong>Perubahan belum berhasil disimpan:</strong>
            <ul class="mt-1 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- RINGKASAN AKUN --}}
        <aside class="owner-card space-y-4">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#315b99] text-base font-bold text-white">
                    {{ strtoupper(mb_substr($user->name ?? 'O', 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-sm font-bold text-[#1d3557]">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500">{{ '@' . $user->username }}</p>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-3 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Status Email</span>
                    @if($user->hasVerifiedEmail())
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                            <i class="fa-solid fa-circle-check"></i> Terverifikasi
                        </span>
                    @elseif($user->hasLocalOrMissingEmail())
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                            <i class="fa-solid fa-triangle-exclamation"></i> Email Lokal
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                            <i class="fa-solid fa-clock"></i> Belum Diverifikasi
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Email Saat Ini</span>
                    <strong class="text-right text-[#1d3557] break-all">{{ $user->email ?: '-' }}</strong>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Jenis Owner</span>
                    <strong class="text-[#315b99]">
                        {{ $user->isPrimaryOwner() ? 'Owner Pertama (Utama)' : 'Owner Tambahan' }}
                    </strong>
                </div>
            </div>

            @if(!$user->hasVerifiedEmail())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-900">
                    @if($user->hasLocalOrMissingEmail())
                        Email saat ini masih berupa alamat lokal (<strong>{{ $user->email ?: 'kosong' }}</strong>). Silakan ubah ke email aktif Anda lalu simpan untuk menerima link verifikasi.
                    @else
                        Email Anda belum diverifikasi. Klik tombol di bawah untuk mengirim ulang link verifikasi ke <strong>{{ $user->email }}</strong>.
                        <form method="POST" action="{{ route('owner.profile.verification.send') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="owner-button w-full text-xs">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Link Verifikasi
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </aside>

        {{-- FORM PROFIL & PASSWORD --}}
        <div class="space-y-5 lg:col-span-2">
            <section class="owner-card">
                <h2 class="text-sm font-bold text-[#1d3557]">Informasi Akun & Email</h2>
                <p class="mt-1 text-xs text-slate-400">
                    Jika Anda mengganti email, sistem akan mengirimkan link verifikasi baru ke alamat email tersebut.
                </p>

                <form method="POST" action="{{ route('owner.profile.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Username</label>
                            <input type="text" name="username" value="{{ old('username', $user->username) }}" required maxlength="50"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Email Aktif</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Nomor HP</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="owner-button">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan & Kirim Verifikasi jika Email Berubah
                        </button>
                    </div>
                </form>
            </section>

            <section class="owner-card">
                <h2 class="text-sm font-bold text-[#1d3557]">Ubah Password</h2>
                <p class="mt-1 text-xs text-slate-400">
                    Gunakan password minimal 8 karakter untuk menjaga keamanan akun Owner.
                </p>

                <form method="POST" action="{{ route('owner.profile.password') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block mb-1.5 text-xs font-semibold text-slate-700">Password Lama</label>
                        <input type="password" name="current_password" required autocomplete="current-password"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Password Baru</label>
                            <input type="password" name="password" required minlength="8" autocomplete="new-password"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-semibold text-slate-700">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#315b99]">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="owner-button">
                            <i class="fa-solid fa-key"></i> Perbarui Password
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
