
<aside class="owner-sidebar" id="ownerMenu">

    <div class="sidebar-brand">
        <a href="{{ route('owner.dashboard') }}" aria-label="Dashboard Owner">
            <img
                src="{{ asset('images/logo.png') }}"
                alt="Laundry Station"
                class="brand-logo">
        </a>
    </div>

    {{-- SEARCH DAN NOTIFIKASI MOBILE --}}
    <div class="owner-sidebar-tools">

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

        <a href="{{ route('owner.notifications.index') }}"
            class="owner-sidebar-notification">

            <i class="fa-regular fa-bell"></i>
            <span>Notifikasi</span>

            @if(($unreadNotificationCount ?? 0) > 0)
                <span class="owner-notification-badge">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
            @endif

        </a>

    </div>

    <nav class="sidebar-nav" aria-label="Navigasi Owner">

        <p class="sidebar-label">MENU UTAMA</p>

        <a href="{{ route('owner.dashboard') }}"
            class="sidebar-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-table-columns"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('owner.transactions.index') }}"
            class="sidebar-link {{ request()->is('owner/transactions*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i>
            <span>Transaksi</span>
        </a>

        <a href="{{ route('owner.services.index') }}"
            class="sidebar-link {{ request()->is('owner/layanan*') ? 'active' : '' }}">
            <i class="fa-solid fa-shirt"></i>
            <span>Layanan</span>
        </a>

        <a href="{{ route('owner.machines.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.machines.*') ? 'active' : '' }}">
            <i class="fa-solid fa-soap"></i>
            <span>Mesin</span>
        </a>

        <a href="{{ route('owner.queues.index') }}"
            class="sidebar-link {{ request()->is('owner/queues*') ? 'active' : '' }}">
            <i class="fa-solid fa-list-ol"></i>
            <span>Antrean</span>
        </a>

        <a href="{{ route('owner.customers.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.customers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i>
            <span>Pelanggan</span>
        </a>

        <a href="{{ route('owner.employees.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.employees.*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-tie"></i>
            <span>Karyawan</span>
        </a>

        <p class="sidebar-label">MANAJEMEN</p>

        <a href="{{ route('owner.reports.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.reports.*') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-column"></i>
            <span>Laporan</span>
        </a>

        <a href="{{ route('owner.activities.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.activities.*') ? 'active' : '' }}">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Log Aktivitas</span>
        </a>

        <a href="{{ route('owner.settings.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.settings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-gear"></i>
            <span>Pengaturan Sistem</span>
        </a>

        <a href="{{ route('owner.profile.index') }}"
            class="sidebar-link {{ request()->routeIs('owner.profile.*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-shield"></i>
            <span>Profil & Verifikasi</span>
        </a>

    </nav>

    <div class="sidebar-bottom">
        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit" class="sidebar-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>

</aside>

<style>
    .owner-sidebar {
        position: sticky;
        top: 0;
        width: 220px;
        flex: 0 0 220px;
        height: 100vh;
        height: 100dvh;
        display: flex;
        flex-direction: column;
        background: white;
        border-right: 1px solid #e2e9f2;
        align-self: flex-start;
        overflow: hidden;
        z-index: 30;
    }

    .owner-sidebar .sidebar-brand {
        min-height: 90px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px 15px;
        border-bottom: 1px solid #edf0f5;
        background: white;
    }

    .owner-sidebar .sidebar-brand a {
        display: flex;
        width: 100%;
        height: 100%;
        align-items: center;
        justify-content: center;
    }

    .owner-sidebar .brand-logo {
        display: block;
        width: 100%;
        max-width: 185px;
        height: 65px;
        object-fit: contain;
    }

    .owner-sidebar-tools {
        display: none;
    }

    .owner-sidebar .sidebar-nav {
        flex: 1;
        min-height: 0;
        padding: 15px 10px;
        overflow-y: auto;
    }

    .owner-sidebar .sidebar-label {
        margin: 13px 8px 8px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .7px;
        color: #9aa8ba;
    }

    .owner-sidebar .sidebar-link {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px 11px;
        margin-bottom: 4px;
        border-radius: 7px;
        color: #536780;
        font-size: 11px;
        transition: .2s;
    }

    .owner-sidebar .sidebar-link i {
        width: 16px;
        text-align: center;
        flex-shrink: 0;
    }

    .owner-sidebar .sidebar-link:hover:not(.active) {
        background: #f0f4fb;
        color: #315b99;
    }

    .owner-sidebar .sidebar-link.active {
        background: #315b99;
        color: white;
        font-weight: 600;
    }

    .owner-sidebar .sidebar-bottom {
        flex-shrink: 0;
        padding: 13px 17px;
        border-top: 1px solid #edf0f5;
        background: white;
    }

    .owner-sidebar .sidebar-logout {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        border: 0;
        background: transparent;
        color: #dc3545;
        font-size: 11px;
        cursor: pointer;
        padding: 7px 0;
    }

    .owner-sidebar .sidebar-logout:hover {
        color: #b42318;
    }

    .owner-sidebar .sidebar-logout i {
        width: 16px;
        text-align: center;
    }

    .owner-sidebar .sidebar-nav::-webkit-scrollbar {
        width: 4px;
    }

    .owner-sidebar .sidebar-nav::-webkit-scrollbar-thumb {
        background: #dce4ef;
        border-radius: 10px;
    }

    .admin-menu-search {
        position: relative;
        width: 100%;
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

    .admin-menu-search input {
        width: 100%;
        min-width: 0;
        border: 0;
        outline: none;
        background: transparent;
        color: #183153;
        font-family: inherit;
        font-size: 11px;
    }

    .admin-menu-search-results {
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

    .admin-menu-search-results[hidden] {
        display: none;
    }

    .admin-search-result {
        display: block;
        padding: 11px 13px;
        color: #40536e;
        font-size: 11px;
    }

    .admin-search-result:hover {
        background: #f0f5fc;
        color: #315b99;
    }

    .admin-search-empty {
        padding: 12px;
        color: #94a3b8;
        font-size: 11px;
    }

    .owner-notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 19px;
        height: 19px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        border-radius: 20px;
        background: #dc2626;
        color: white;
        font-size: 9px;
        font-weight: 700;
    }

    .owner-sidebar-notification {
        position: relative;
        min-height: 42px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid #e5ebf3;
        border-radius: 9px;
        color: #475569;
        font-size: 12px;
    }

    .owner-sidebar-notification > i {
        width: 19px;
        color: #315b99;
    }

    .owner-sidebar-notification .owner-notification-badge {
        position: static;
        margin-left: auto;
        border: 0;
    }

    @media(max-width: 900px) {
        .owner-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            width: 270px;
            max-width: 85vw;
            height: 100dvh;
            transform: translateX(-105%);
            transition: transform .25s ease;
            z-index: 1000;
            box-shadow: none;
        }

        .owner-sidebar.show {
            transform: translateX(0);
            box-shadow: 8px 0 30px rgba(20,40,70,.15);
        }

        .owner-sidebar-tools {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f5;
        }
    }

    @media(prefers-reduced-motion: reduce) {
        .owner-sidebar,
        .owner-sidebar .sidebar-link {
            transition: none;
        }
    }
</style>
