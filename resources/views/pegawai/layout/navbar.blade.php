
@php
    $pegawai = auth()->user();
    $pegawaiName = $pegawai->name ?? 'Pegawai';
    $pegawaiInitial = strtoupper(mb_substr($pegawaiName, 0, 1));
    $unreadNotificationCount = $unreadNotificationCount ?? 0;
@endphp

<header class="pegawai-navbar">

    <div class="navbar-left">

        <button
            type="button"
            id="sidebarToggle"
            class="mobile-menu-button"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="pegawaiSidebar">

            <i class="fa-solid fa-bars"></i>

        </button>

        <div class="navbar-title">
            @yield('page-title', 'Dashboard Pegawai')
        </div>

    </div>

    <div class="navbar-right">

        {{-- TANGGAL --}}
        <div class="navbar-date">
            <i class="fa-regular fa-calendar"></i>
            {{ now()->translatedFormat('d F Y') }}
        </div>

        {{-- SEARCH DESKTOP --}}
        <div class="admin-menu-search pegawai-navbar-search">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="search"
                class="admin-menu-search-input"
                placeholder="Cari menu..."
                autocomplete="off"
                aria-label="Cari menu">

            <div class="admin-menu-search-results" hidden></div>
        </div>

        {{-- NOTIFIKASI TERBARU --}}
        @include('notifications.dropdown', [
            'unreadNotificationCount' => $unreadNotificationCount
        ])

        {{-- INFORMASI PEGAWAI --}}
        <div class="navbar-profile">

            <div class="profile-avatar">
                {{ $pegawaiInitial }}
            </div>

            <div>
                <div class="profile-name">
                    {{ $pegawaiName }}
                </div>

                <div class="profile-role">
                    Kasir / Pegawai
                </div>
            </div>

        </div>

    </div>

</header>

<style>
    .pegawai-navbar-search {
        width: 260px;
    }

    .pegawai-navbar .admin-menu-search {
        position: relative;
        height: 40px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 12px;
        border: 1px solid #e5ebf3;
        border-radius: 10px;
        background: #f8fafc;
        color: #8193ad;
    }

    .pegawai-navbar .admin-menu-search input {
        width: 100%;
        min-width: 0;
        border: 0;
        outline: none;
        background: transparent;
        color: #183153;
        font-size: 11px;
    }

    .pegawai-navbar .admin-menu-search-results {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 1200;
        max-height: 260px;
        overflow-y: auto;
        background: white;
        border: 1px solid #e5ebf3;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(32,65,110,.13);
    }

    .pegawai-navbar .admin-menu-search-results[hidden] {
        display: none;
    }

    .pegawai-navbar .admin-search-result {
        display: block;
        padding: 11px 13px;
        color: #40536e;
        font-size: 11px;
    }

    .pegawai-navbar .admin-search-result:hover {
        background: #f0f5fc;
        color: #315b99;
    }

    .pegawai-navbar .admin-search-empty {
        padding: 12px;
        color: #94a3b8;
        font-size: 11px;
    }

    @media(max-width: 900px) {
        .pegawai-navbar .navbar-title,
        .pegawai-navbar .navbar-right {
            display: none;
        }

        .pegawai-navbar .navbar-left {
            width: 100%;
        }

        .pegawai-navbar .mobile-menu-button {
            display: inline-flex;
        }
    }
</style>
