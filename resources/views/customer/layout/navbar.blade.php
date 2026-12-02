@php
$customer = auth()->user();
$customerName = $customer->name ?? 'Pelanggan';
$initial = strtoupper(mb_substr($customerName, 0, 1));

$unreadNotificationCount = $customer
? $customer->notifications()->whereNull('read_at')->count()
: 0;

$isProfilePage = request()->routeIs('customer.profile.*');
@endphp

<header class="customer-navbar">

    <div class="customer-navbar-inner">

        {{-- LOGO --}}
        <a href="{{ route('customer.dashboard') }}" class="customer-brand">
            <img src="{{ asset('images/logo.png') }}"
                alt="Laundry Station"
                onerror="this.style.display='none'">
        </a>

        {{-- NAVIGASI DESKTOP --}}
        <nav class="customer-desktop-nav">

            <a href="{{ route('customer.dashboard') }}"
                class="{{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <a href="{{ route('customer.transactions.create') }}"
                class="{{ request()->routeIs('customer.transactions.*') ? 'active' : '' }}">
                Pesanan
            </a>

            <a href="{{ route('customer.queues.index') }}"
                class="{{ request()->routeIs('customer.queues.*') ? 'active' : '' }}">
                Antrean
            </a>

            <a href="{{ route('customer.history.index') }}"
                class="{{ request()->routeIs('customer.history.*') ? 'active' : '' }}">
                Riwayat
            </a>

        </nav>

        {{-- AKSI DESKTOP --}}
        <div class="customer-desktop-actions">

            {{-- NOTIFIKASI TERBARU --}}
            @include('notifications.dropdown', [
                'unreadNotificationCount' => $unreadNotificationCount
            ])

            {{-- PROFIL --}}
            <a href="{{ route('customer.profile.index') }}"
                class="customer-profile-link">

                <div class="customer-profile-text">
                    <span>Selamat Datang,</span>
                    <strong>{{ $customerName }}</strong>
                </div>

                <div class="customer-avatar {{ $isProfilePage ? 'profile-active' : '' }}">
                    {{ $initial }}
                </div>
            </a>

            {{-- LOGOUT --}}
            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <button type="submit"
                    class="customer-logout-button"
                    title="Keluar">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </form>

        </div>

        {{-- HAMBURGER MOBILE --}}
        <button type="button"
            id="customerMenuButton"
            class="customer-mobile-toggle"
            aria-label="Buka menu"
            aria-expanded="false"
            aria-controls="customerMobileMenu">

            <i class="fa-solid fa-bars"></i>
        </button>

    </div>

    {{-- MENU MOBILE --}}
    <div id="customerMobileMenu" class="customer-mobile-menu">

        <div class="customer-mobile-user">
            <div class="customer-avatar">
                {{ $initial }}
            </div>

            <div>
                <strong>{{ $customerName }}</strong>
                <span>Pelanggan Laundry Station</span>
            </div>
        </div>

        <nav class="customer-mobile-nav">

            <a href="{{ route('customer.dashboard') }}">
                <i class="fa-solid fa-house"></i>
                Dashboard
            </a>

            <a href="{{ route('customer.transactions.create') }}">
                <i class="fa-solid fa-receipt"></i>
                Pesanan
            </a>

            <a href="{{ route('customer.queues.index') }}">
                <i class="fa-solid fa-list-ol"></i>
                Antrean
            </a>

            <a href="{{ route('customer.history.index') }}">
                <i class="fa-solid fa-clock-rotate-left"></i>
                Riwayat
            </a>

            <a href="{{ route('customer.notifications.index') }}">
                <i class="fa-regular fa-bell"></i>
                Notifikasi

                @if($unreadNotificationCount > 0)
                <span class="customer-menu-badge">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
                @endif
            </a>

            <a href="{{ route('customer.profile.index') }}">
                <i class="fa-solid fa-user-pen"></i>
                Profil & Akun
            </a>

        </nav>

        <form action="{{ route('logout') }}" method="POST"
            class="customer-mobile-logout">
            @csrf

            <button type="submit">
                <i class="fa-solid fa-right-from-bracket"></i>
                Keluar
            </button>
        </form>

    </div>

</header>

<style>
    .customer-navbar {
        position: sticky;
        top: 0;
        z-index: 100;
        width: 100%;
        background: #fff;
        border-bottom: 1px solid #e5ebf3;
    }

    .customer-navbar-inner {
        width: 100%;
        max-width: 1760px;
        min-height: 76px;
        margin: auto;
        padding: 0 clamp(16px, 3.2vw, 54px);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
    }

    .customer-brand {
        display: flex;
        align-items: center;
        flex-shrink: 0;
    }

    .customer-brand img {
        width: 165px;
        max-height: 54px;
        object-fit: contain;
    }

    .customer-desktop-nav {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .customer-desktop-nav a {
        padding: 10px 15px;
        border-radius: 9px;
        color: #475569;
        font-size: 13px;
        transition: .2s;
    }

    .customer-desktop-nav a:hover,
    .customer-desktop-nav a.active {
        background: #eaf1fc;
        color: #315b99;
        font-weight: 600;
    }

    .customer-desktop-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }

    .customer-notification-button,
    .customer-logout-button {
        position: relative;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #dfe8f4;
        border-radius: 12px;
        background: white;
        color: #315b99;
        font-size: 16px;
        cursor: pointer;
        transition: .2s;
    }

    .customer-notification-button:hover {
        background: #f3f7fd;
    }

    .customer-notification-badge,
    .customer-menu-badge {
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

    .customer-profile-link {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 5px 7px;
        border-radius: 10px;
        color: inherit;
        text-decoration: none;
    }

    .customer-profile-link:hover {
        background: #f3f7fd;
    }

    .customer-profile-text {
        text-align: right;
        line-height: 1.4;
    }

    .customer-profile-text span {
        display: block;
        color: #94a3b8;
        font-size: 10px;
    }

    .customer-profile-text strong {
        display: block;
        color: #183153;
        font-size: 12px;
    }

    .customer-avatar {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #dbeafe;
        color: #315b99;
        font-size: 14px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .customer-avatar.profile-active {
        background: #315b99;
        color: white;
        box-shadow: 0 0 0 3px #dbeafe;
    }

    .customer-logout-button {
        color: #ef4444;
    }

    .customer-logout-button:hover {
        background: #fef2f2;
        border-color: #fecaca;
    }

    .customer-mobile-toggle,
    .customer-mobile-menu {
        display: none;
    }

    @media(max-width: 768px) {

        .customer-navbar-inner {
            min-height: 68px;
            padding: 0 16px;
            gap: 12px;
        }

        .customer-brand img {
            width: 145px;
            max-height: 48px;
        }

        .customer-desktop-nav,
        .customer-desktop-actions {
            display: none;
        }

        .customer-mobile-toggle {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dfe8f4;
            border-radius: 12px;
            background: white;
            color: #315b99;
            font-size: 20px;
            cursor: pointer;
        }

        .customer-mobile-menu {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            padding: 16px;
            background: white;
            border-top: 1px solid #e5ebf3;
            border-bottom: 1px solid #e5ebf3;
            box-shadow: 0 10px 25px rgba(32, 65, 110, .10);
            flex-direction: column;
            gap: 14px;
        }

        .customer-mobile-menu.is-open {
            display: flex;
        }

        .customer-mobile-user {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: #f3f7fd;
            border-radius: 12px;
        }

        .customer-mobile-user strong,
        .customer-mobile-user span {
            display: block;
        }

        .customer-mobile-user strong {
            color: #183153;
            font-size: 13px;
        }

        .customer-mobile-user span {
            color: #8193ad;
            font-size: 11px;
            margin-top: 3px;
        }

        .customer-mobile-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .customer-mobile-nav a {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 12px;
            border-radius: 9px;
            color: #475569;
            font-size: 13px;
            text-decoration: none;
        }

        .customer-mobile-nav a:hover {
            background: #eaf1fc;
            color: #315b99;
        }

        .customer-mobile-nav a i {
            width: 20px;
            color: #315b99;
        }

        .customer-mobile-nav .customer-menu-badge {
            position: static;
            margin-left: auto;
            border: 0;
        }

        .customer-mobile-logout {
            border-top: 1px solid #e5ebf3;
            padding-top: 12px;
        }

        .customer-mobile-logout button {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border: 0;
            border-radius: 9px;
            background: #fef2f2;
            color: #dc2626;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const button = document.getElementById('customerMenuButton');
        const menu = document.getElementById('customerMobileMenu');

        if (!button || !menu) return;

        button.addEventListener('click', function() {

            const isOpen = menu.classList.toggle('is-open');

            button.setAttribute('aria-expanded', String(isOpen));

            button.querySelector('i').classList.toggle('fa-bars', !isOpen);
            button.querySelector('i').classList.toggle('fa-xmark', isOpen);
        });

        menu.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                menu.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');

                button.querySelector('i').classList.remove('fa-xmark');
                button.querySelector('i').classList.add('fa-bars');
            });
        });

    });
</script>