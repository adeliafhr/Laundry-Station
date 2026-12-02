@extends('customer.layout.app')

@section('title', 'Profil & Akun Saya')

@push('styles')
<style>
    .profile-page {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .profile-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        width: fit-content;
        color: var(--ls-primary);
        font-size: 12px;
        font-weight: 600;
    }

    .profile-hero {
        padding: 23px 26px;
        border: 1px solid var(--ls-border);
        border-radius: 15px;
        background: linear-gradient(120deg, #e7effb, #f7faff);
    }

    .profile-hero h1 {
        margin: 0;
        color: var(--ls-ink);
        font-size: 23px;
        font-weight: 700;
    }

    .profile-hero p {
        margin: 6px 0 0;
        color: var(--ls-muted);
        font-size: 12px;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: 290px minmax(0, 1fr);
        gap: 16px;
        align-items: start;
    }

    .profile-summary {
        padding: 25px 21px;
        text-align: center;
    }

    .profile-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 78px;
        height: 78px;
        margin: 0 auto 13px;
        border: 2px solid #a9c3e6;
        border-radius: 50%;
        background: #e2ecfa;
        color: var(--ls-primary);
        font-size: 27px;
        font-weight: 700;
    }

    .profile-summary h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
    }

    .profile-email {
        margin: 4px 0 19px;
        color: var(--ls-muted);
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .profile-divider {
        height: 1px;
        margin: 15px 0;
        background: var(--ls-border);
    }

    .profile-detail {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        padding: 9px 0;
        text-align: left;
        font-size: 11px;
    }

    .profile-detail span {
        color: var(--ls-muted);
    }

    .profile-detail strong {
        color: var(--ls-ink);
        text-align: right;
        overflow-wrap: anywhere;
    }

    .profile-content {
        display: flex;
        flex-direction: column;
        gap: 16px;
        min-width: 0;
    }

    .profile-panel {
        padding: 22px;
    }

    .profile-panel-header {
        padding-bottom: 14px;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--ls-border);
    }

    .profile-panel-header h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }

    .profile-panel-header p {
        margin: 4px 0 0;
        color: var(--ls-muted);
        font-size: 11px;
    }

    .profile-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .profile-field {
        min-width: 0;
    }

    .profile-field.full {
        grid-column: 1 / -1;
    }

    .profile-field label {
        display: block;
        margin-bottom: 7px;
        color: var(--ls-ink);
        font-size: 11px;
        font-weight: 600;
    }

    .profile-field .ls-input {
        min-height: 42px;
    }

    .profile-field .is-invalid {
        border-color: #dc6262;
    }

    .profile-error {
        display: block;
        margin-top: 5px;
        color: #dc4545;
        font-size: 10px;
    }

    .profile-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        margin-top: 19px;
    }

    .profile-password-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        margin-right: 8px;
        border-radius: 9px;
        background: #eaf1fc;
        color: var(--ls-primary);
    }

    .profile-alert {
        padding: 12px 15px;
        border: 1px solid #f2caca;
        border-radius: 10px;
        background: #fff5f5;
        color: #b83c3c;
        font-size: 12px;
    }

    @media (max-width: 850px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }

        .profile-summary {
            max-width: none;
        }
    }

    @media (max-width: 560px) {
        .profile-hero {
            padding: 19px;
        }

        .profile-hero h1 {
            font-size: 19px;
        }

        .profile-panel {
            padding: 17px;
        }

        .profile-fields {
            grid-template-columns: 1fr;
        }

        .profile-field.full {
            grid-column: auto;
        }

        .profile-actions {
            flex-direction: column-reverse;
        }

        .profile-actions button {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

@php
$initial = \Illuminate\Support\Str::upper(
\Illuminate\Support\Str::substr($user->name ?? 'C', 0, 1)
);
@endphp

<div class="profile-page">

    {{-- KEMBALI --}}
    <a href="{{ route('customer.dashboard') }}" class="profile-back">
        <i class="fa-solid fa-arrow-left"></i>
        Kembali ke Dashboard
    </a>

    {{-- HEADER --}}
    <section class="profile-hero">
        <h1>Profil & Akun Saya</h1>
        <p>
            Kelola informasi akun Anda dan perbarui password
            secara berkala untuk menjaga keamanan.
        </p>
    </section>

    {{-- VALIDATION ERROR --}}
    @if($errors->any())
    <div class="profile-alert">
        <i class="fa-solid fa-circle-exclamation mr-2"></i>
        Terdapat kesalahan pada input. Silakan periksa kembali
        data yang kamu masukkan.
    </div>
    @endif

    <div class="profile-grid">

        {{-- ================================= --}}
        {{-- KOLOM KIRI: INFORMASI AKUN --}}
        {{-- ================================= --}}

        <aside class="ls-card profile-summary">

            <div class="profile-avatar">
                {{ $initial }}
            </div>

            <h2>{{ $user->name }}</h2>

            <p class="profile-email">
                {{ $user->email ?: 'Email belum ditambahkan' }}
            </p>

            @if(!empty($user->email))
                <div class="mb-3">
                    @if($user->hasVerifiedEmail())
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-[10px] font-semibold text-green-700">
                            <i class="fa-solid fa-circle-check"></i> Email Terverifikasi
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-[10px] font-semibold text-amber-800">
                            <i class="fa-solid fa-clock"></i> Belum Diverifikasi
                        </span>
                        @if(!$user->hasLocalOrMissingEmail())
                            <form method="POST" action="{{ route('customer.profile.verification.send') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="text-[11px] font-semibold text-[#315b99] hover:underline">
                                    <i class="fa-solid fa-paper-plane mr-1"></i> Kirim Link Verifikasi
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            @endif

            <div class="profile-divider"></div>

            <div class="profile-detail">
                <span>Username</span>
                <strong>{{ '@' . $user->username }}</strong>
            </div>

            <div class="profile-detail">
                <span>Nomor HP</span>
                <strong>{{ $user->phone ?: '-' }}</strong>
            </div>

            <div class="profile-detail">
                <span>Member Sejak</span>
                <strong>
                    {{ $user->created_at?->translatedFormat('d M Y') ?? '-' }}
                </strong>
            </div>

            <div class="profile-detail">
                <span>Total Stamp</span>
                <strong>
                    {{ number_format((int) ($user->stamps ?? 0)) }}
                    Stamp
                </strong>
            </div>

            <div class="profile-divider"></div>

            <div class="text-left text-xs text-slate-500">
                <i class="fa-solid fa-shield-halved text-blue-600 mr-1"></i>
                Informasi akun hanya dapat diubah oleh pemilik akun.
            </div>

        </aside>

        {{-- ================================= --}}
        {{-- KOLOM KANAN --}}
        {{-- ================================= --}}

        <div class="profile-content">

            {{-- FORM INFORMASI PROFIL --}}

            <section class="ls-card profile-panel">

                <div class="profile-panel-header">
                    <h2>Informasi Profil</h2>
                    <p>
                        Perbarui nama, username, nomor HP,
                        dan alamat email akun Anda.
                    </p>
                </div>

                <form
                    action="{{ route('customer.profile.update') }}"
                    method="POST">
                    @csrf
                    @method('PUT')

                    <div class="profile-fields">

                        {{-- NAMA --}}
                        <div class="profile-field">
                            <label for="name">Nama Lengkap</label>

                            <input
                                type="text"
                                name="name"
                                id="name"
                                class="ls-input @error('name') is-invalid @enderror"
                                value="{{ old('name', $user->name) }}"
                                placeholder="Masukkan nama lengkap"
                                required>

                            @error('name')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- USERNAME --}}
                        <div class="profile-field">
                            <label for="username">Username</label>

                            <input
                                type="text"
                                name="username"
                                id="username"
                                class="ls-input @error('username') is-invalid @enderror"
                                value="{{ old('username', $user->username) }}"
                                placeholder="Masukkan username"
                                required>

                            @error('username')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- NOMOR HP --}}
                        <div class="profile-field">
                            <label for="phone">Nomor HP / WhatsApp</label>

                            <input
                                type="text"
                                name="phone"
                                id="phone"
                                class="ls-input @error('phone') is-invalid @enderror"
                                value="{{ old('phone', $user->phone) }}"
                                placeholder="Contoh: 081234567890">

                            @error('phone')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- EMAIL --}}
                        <div class="profile-field">
                            <label for="email">Alamat Email</label>

                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="ls-input @error('email') is-invalid @enderror"
                                value="{{ old('email', $user->email) }}"
                                placeholder="nama@email.com">

                            @error('email')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                    </div>

                    <div class="profile-actions">

                        <button
                            type="reset"
                            class="ls-outline">
                            Reset
                        </button>

                        <button
                            type="submit"
                            class="ls-button">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </section>

            {{-- FORM GANTI PASSWORD --}}

            <section class="ls-card profile-panel">

                <div class="profile-panel-header">
                    <h2>
                        <span class="profile-password-icon">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        Ganti Password
                    </h2>

                    <p>
                        Masukkan password lama lalu ketik password
                        baru sebanyak 2 kali dengan isi yang sama.
                    </p>
                </div>

                <form
                    action="{{ route('customer.profile.password') }}"
                    method="POST">
                    @csrf
                    @method('PUT')

                    <div class="profile-fields">

                        {{-- PASSWORD LAMA --}}
                        <div class="profile-field full">
                            <label for="current_password">
                                Password Lama
                            </label>

                            <input
                                type="password"
                                name="current_password"
                                id="current_password"
                                class="ls-input @error('current_password') is-invalid @enderror"
                                placeholder="Masukkan password lama Anda"
                                autocomplete="current-password"
                                required>

                            @error('current_password')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- PASSWORD BARU --}}
                        <div class="profile-field">
                            <label for="password">
                                Password Baru
                            </label>

                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="ls-input @error('password') is-invalid @enderror"
                                placeholder="Masukkan password baru"
                                autocomplete="new-password"
                                required>

                            @error('password')
                            <span class="profile-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- KONFIRMASI --}}
                        <div class="profile-field">
                            <label for="password_confirmation">
                                Konfirmasi Password Baru
                            </label>

                            <input
                                type="password"
                                name="password_confirmation"
                                id="password_confirmation"
                                class="ls-input"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password"
                                required>
                        </div>

                    </div>

                    <div class="profile-actions">

                        <button
                            type="reset"
                            class="ls-outline">
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="ls-button">
                            <i class="fa-solid fa-rotate"></i>
                            Simpan Password Baru
                        </button>

                    </div>

                </form>

            </section>

        </div>

    </div>

</div>

@endsection