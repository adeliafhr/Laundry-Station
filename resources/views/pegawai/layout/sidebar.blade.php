<aside class="pegawai-sidebar" id="pegawaiSidebar">

    {{-- ========================================
         BRAND / LOGO
    ========================================= --}}

    <div class="sidebar-brand">

        <a href="{{ route('cashier.dashboard') }}"
            aria-label="Laundry Station Dashboard">

            <img
                src="{{ asset('images/logo.png') }}"
                alt="Laundry Station"
                class="brand-logo">

        </a>

    </div>

    {{-- SEARCH DAN NOTIFIKASI MOBILE --}}
    <div class="pegawai-sidebar-tools">
        <div class="admin-menu-search">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="search"
                class="admin-menu-search-input"
                placeholder="Cari menu..."
                autocomplete="off"
                aria-label="Cari menu">

            <div class="admin-menu-search-results" hidden></div>
        </div>

        <a href="{{ route('cashier.notifications.index') }}"
            class="pegawai-sidebar-notification">

            <i class="fa-regular fa-bell"></i>
            <span>Notifikasi</span>

            @if(($unreadNotificationCount ?? 0) > 0)
                <span class="pegawai-notification-badge">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
            @endif
        </a>
    </div>


    {{-- ========================================
         MENU NAVIGASI
    ========================================= --}}

    <nav class="sidebar-menu" aria-label="Navigasi Pegawai">

        {{-- MENU UTAMA --}}

        <p class="sidebar-label">
            MENU UTAMA
        </p>

        <a href="{{ route('cashier.dashboard') }}"
            class="sidebar-link {{ request()->routeIs('cashier.dashboard') ? 'active' : '' }}">

            <i class="fa-solid fa-border-all"></i>

            <span>Dashboard</span>

        </a>


        {{-- TRANSAKSI --}}

        <p class="sidebar-label">
            TRANSAKSI
        </p>

        <a href="{{ route('cashier.transactions.regular') }}"
            class="sidebar-link {{ request()->routeIs('cashier.transactions.regular') ? 'active' : '' }}">

            <i class="fa-solid fa-shirt"></i>

            <span>Reguler / Drop Off</span>

        </a>


        <a href="{{ route('cashier.transactions.coin') }}"
            class="sidebar-link {{ request()->routeIs('cashier.transactions.coin') ? 'active' : '' }}">

            <i class="fa-solid fa-coins"></i>

            <span>Self Service / Coin</span>

        </a>


        {{-- OPERASIONAL --}}

        <p class="sidebar-label">
            OPERASIONAL
        </p>


        <a href="{{ route('cashier.queues.index') }}"
            class="sidebar-link {{ request()->routeIs('cashier.queues.*') ? 'active' : '' }}">

            <i class="fa-solid fa-list-ol"></i>

            <span>Manajemen Antrean</span>

        </a>


        <a href="{{ route('cashier.machines.index') }}"
            class="sidebar-link {{ request()->routeIs('cashier.machines.*') ? 'active' : '' }}">

            <i class="fa-solid fa-soap"></i>

            <span>Manajemen Mesin</span>

        </a>

    </nav>


    {{-- ========================================
         LOGOUT
    ========================================= --}}

    <div class="sidebar-bottom">

        <form action="{{ route('logout') }}" method="POST">

            @csrf

            <button type="submit" class="logout-link"
                onclick="return confirm('Apakah Anda yakin ingin keluar dari akun?')">

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>Keluar</span>

            </button>

        </form>

    </div>

</aside>


<style>
    /* ========================================
   SIDEBAR UTAMA
======================================== */

    .pegawai-sidebar {

        position: sticky;
        top: 0;

        flex: 0 0 270px;
        width: 270px;

        height: 100vh;
        height: 100dvh;

        display: flex;
        flex-direction: column;

        background: #ffffff;

        border-right: 1px solid #e2e9f2;

        align-self: flex-start;

        z-index: 50;

        overflow: hidden;

    }


    /* ========================================
   BRAND / LOGO
======================================== */

    .sidebar-brand {

        height: 100px;
        min-height: 100px;

        display: flex;
        align-items: center;
        justify-content: center;

        padding: 12px 18px;

        border-bottom: 1px solid #e8edf5;

    }

    .sidebar-brand a {

        display: flex;
        align-items: center;
        justify-content: center;

        width: 100%;
        height: 100%;

    }

    .brand-logo {

        display: block;

        width: 100%;
        max-width: 225px;

        height: 75px;

        object-fit: contain;

    }


    /* SEARCH DAN NOTIFIKASI KHUSUS SIDEBAR MOBILE */
    .pegawai-sidebar-tools {
        display: none;
    }

    .pegawai-sidebar-notification {
        position: relative;
        min-height: 43px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 14px;
        border: 1px solid #e2e9f2;
        border-radius: 8px;
        color: #536780;
        font-size: 12px;
        font-weight: 600;
    }

    .pegawai-sidebar-notification > i {
        width: 18px;
        text-align: center;
        color: #315b99;
    }

    .pegawai-sidebar-notification .pegawai-notification-badge {
        position: static;
        margin-left: auto;
        border: 0;
    }

    /* ========================================
   MENU NAVIGASI
======================================== */

    .sidebar-menu {

        flex: 1;
        min-height: 0;

        overflow-y: auto;
        overscroll-behavior: contain;

        padding: 20px 14px;

    }

    .sidebar-label {

        margin: 15px 10px 10px;

        font-size: 10px;
        font-weight: 700;

        letter-spacing: .6px;

        color: #9aa9bd;

    }

    .sidebar-link {

        display: flex;
        align-items: center;

        gap: 12px;

        width: 100%;
        min-height: 43px;

        padding: 12px 14px;

        margin-bottom: 6px;

        border-radius: 8px;

        text-decoration: none;

        color: #536780;

        font-size: 12px;
        font-weight: 500;

        transition: all .2s ease;

    }

    .sidebar-link i {

        width: 18px;

        text-align: center;

        font-size: 14px;

        flex-shrink: 0;

    }

    .sidebar-link span {

        flex: 1;

    }


    /* ========================================
   HOVER MENU
======================================== */

    .sidebar-link:hover:not(.active) {

        background: #f0f4fb;

        color: #315b99;

    }


    /* ========================================
   MENU AKTIF
======================================== */

    .sidebar-link.active {

        background: #315b99;

        color: #ffffff;

        font-weight: 600;

        box-shadow: 0 3px 8px rgba(49, 91, 153, .12);

    }

    .sidebar-link.active:hover {

        background: #294e87;

        color: #ffffff;

    }


    /* ========================================
   LOGOUT
======================================== */

    .sidebar-bottom {

        flex-shrink: 0;

        padding: 16px 20px;

        border-top: 1px solid #e8edf5;

        background: #ffffff;

    }

    .sidebar-bottom form {

        width: 100%;

    }

    .logout-link {

        display: flex;
        align-items: center;

        gap: 12px;

        width: 100%;

        padding: 11px 5px;

        border: none;

        background: transparent;

        color: #dc3545;

        font-size: 12px;
        font-weight: 600;

        cursor: pointer;

        transition: .2s;

    }

    .logout-link:hover {

        color: #b02a37;

        background: #fff5f5;

        border-radius: 7px;

    }

    .logout-link i {

        width: 18px;

        text-align: center;

    }


    /* ========================================
   SCROLLBAR
======================================== */

    .sidebar-menu::-webkit-scrollbar {

        width: 4px;

    }

    .sidebar-menu::-webkit-scrollbar-track {

        background: transparent;

    }

    .sidebar-menu::-webkit-scrollbar-thumb {

        background: #dce4ef;

        border-radius: 10px;

    }


    /* ========================================
   RESPONSIVE MOBILE
======================================== */

    @media(max-width: 900px) {

        .pegawai-sidebar {

            position: fixed;

            top: 0;
            left: 0;

            width: 270px;
            max-width: 85vw;

            height: 100vh;
            height: 100dvh;

            transform: translateX(-105%);

            transition: transform .25s ease;

            z-index: 1000;

            box-shadow: none;

        }

        .pegawai-sidebar.show {

            transform: translateX(0);

            box-shadow: 8px 0 30px rgba(20, 40, 70, .12);

        }

        .pegawai-sidebar-tools {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 14px 14px;
            border-bottom: 1px solid #e8edf5;
        }

    }


    /* ========================================
   REDUCE MOTION
======================================== */

    @media(prefers-reduced-motion: reduce) {

        .pegawai-sidebar,
        .sidebar-link {

            transition: none;

        }

    }
</style>