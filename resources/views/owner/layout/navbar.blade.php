
@php
    $owner = auth()->user();
    $ownerName = $owner->name ?? 'Owner';
    $ownerInitial = strtoupper(mb_substr($ownerName, 0, 1));
    $unreadNotificationCount = $unreadNotificationCount ?? 0;
@endphp

<header class="owner-navbar">

    <div class="owner-navbar-left">

        <button
            type="button"
            id="ownerMenuButton"
            class="owner-mobile-toggle"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="ownerMenu">

            <i class="fa-solid fa-bars"></i>
        </button>

        <h1 class="owner-navbar-title">
            @yield('page-title', 'Dashboard Owner')
        </h1>

    </div>

    <div class="owner-navbar-right">

        {{-- SEARCH DESKTOP --}}
        <div class="admin-menu-search owner-navbar-search">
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

        <span class="owner-navbar-divider"></span>

        {{-- INFORMASI PENGGUNA, BUKAN LINK PROFIL --}}
        <div class="owner-navbar-user">

            <div class="owner-navbar-avatar">
                {{ $ownerInitial }}
            </div>

            <div class="owner-navbar-user-info">
                <strong>{{ $ownerName }}</strong>
                <small>Super Admin</small>
            </div>

        </div>

    </div>

</header>

<style>
    .owner-navbar {
        height: 72px;
        flex: 0 0 72px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 0 25px;
        background: white;
        border-bottom: 1px solid #e5ebf3;
    }

    .owner-navbar-left,
    .owner-navbar-right {
        display: flex;
        align-items: center;
    }

    .owner-navbar-left { gap: 13px; }

    .owner-navbar-title {
        margin: 0;
        color: #1d3557;
        font-size: 15px;
        font-weight: 600;
    }

    .owner-navbar-right { gap: 15px; }

    .owner-navbar-search { width: 280px; }

    .owner-notification-button {
        position: relative;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e5ebf3;
        border-radius: 10px;
        background: white;
        color: #315b99;
        font-size: 16px;
    }

    .owner-notification-button:hover {
        background: #f3f7fd;
    }

    .owner-navbar-divider {
        width: 1px;
        height: 32px;
        background: #e5ebf3;
    }

    .owner-navbar-user {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .owner-navbar-avatar {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #315b99;
        color: white;
        font-size: 11px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .owner-navbar-user-info strong {
        display: block;
        color: #24364f;
        font-size: 10px;
    }

    .owner-navbar-user-info small {
        display: block;
        margin-top: 3px;
        color: #8193ad;
        font-size: 9px;
    }

    .owner-mobile-toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid #e5ebf3;
        border-radius: 10px;
        background: white;
        color: #315b99;
        font-size: 19px;
        cursor: pointer;
    }

    @media(max-width: 900px) {
        .owner-navbar {
            height: 62px;
            flex-basis: 62px;
            padding: 0 15px;
        }

        .owner-navbar-left {
            width: 100%;
        }

        .owner-navbar-title,
        .owner-navbar-right {
            display: none;
        }

        .owner-mobile-toggle {
            display: flex;
        }
    }
</style>