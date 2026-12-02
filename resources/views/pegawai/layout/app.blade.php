
@php
    $currentUser = auth()->user();
    $unreadNotificationCount = $currentUser
        ? $currentUser->notifications()->whereNull('read_at')->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard Pegawai') - Laundry Station</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { box-sizing: border-box; }

        html { min-height: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            background: #f3f6fb;
            color: #1e3554;
            font-size: 13px;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button, input, select, textarea {
            font-family: inherit;
        }

        /* MAIN LAYOUT */

        .pegawai-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .pegawai-main {
            flex: 1;
            min-width: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* NAVBAR */

        .pegawai-navbar {
            height: 82px;
            min-height: 82px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 27px;
            background: #fff;
            border-bottom: 1px solid #e1e9f3;
            position: sticky;
            top: 0;
            z-index: 80;
        }

        .navbar-left,
        .navbar-right {
            display: flex;
            align-items: center;
        }

        .navbar-left {
            gap: 12px;
            min-width: 0;
        }

        .navbar-title {
            font-size: 17px;
            font-weight: 700;
            color: #183153;
        }

        .navbar-right { gap: 14px; }

        .navbar-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-avatar {
            width: 39px;
            height: 39px;
            flex: none;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #315b99;
            color: #fff;
            font-weight: 700;
        }

        .profile-name {
            font-size: 11px;
            font-weight: 700;
            color: #263d5b;
        }

        .profile-role {
            font-size: 10px;
            color: #899bb3;
            margin-top: 3px;
        }

        .navbar-date {
            font-size: 11px;
            color: #8193aa;
            white-space: nowrap;
        }

        .pegawai-navbar-search { width: 260px; }

        .pegawai-notification-button {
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

        .pegawai-notification-button:hover {
            background: #f3f7fd;
        }

        .pegawai-notification-badge {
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

        /* MOBILE MENU BUTTON */

        .mobile-menu-button {
            display: none;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border: 1px solid #e5ebf3;
            border-radius: 10px;
            background: #fff;
            color: #315b99;
            font-size: 19px;
            cursor: pointer;
        }

        /* CONTENT */

        .pegawai-content {
            flex: 1;
            width: 100%;
            min-width: 0;
            padding: 25px 27px;
        }

        /* GENERAL COMPONENTS */

        .ls-card {
            background: #fff;
            border: 1px solid #e0e8f2;
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(35,65,105,.025);
        }

        .ls-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 9px;
            background: #315b99;
            color: white;
            padding: 11px 17px;
            border: 0;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .ls-button:hover { background: #244878; }

        .ls-button:disabled {
            opacity: .55;
            cursor: not-allowed;
        }

        .ls-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 30px;
            background: #eaf1fc;
            color: #315b99;
            padding: 6px 11px;
            font-size: 10px;
            font-weight: 600;
        }

        .ls-input {
            width: 100%;
            border: 1px solid #dce5f0;
            border-radius: 8px;
            background: white;
            padding: 10px 12px;
            font-size: 12px;
            color: #263d5b;
            outline: none;
        }

        .ls-input:focus {
            border-color: #315b99;
            box-shadow: 0 0 0 3px rgba(49,91,153,.08);
        }

        /* FOOTER */

        .pegawai-footer {
            background: white;
            border-top: 1px solid #e1e9f3;
            padding: 15px 27px;
            color: #91a1b6;
            font-size: 10px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        /* SIDEBAR BACKDROP */

        .pegawai-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
            padding: 0;
            background: rgba(17,35,60,.45);
            z-index: 999;
            cursor: pointer;
        }

        .pegawai-sidebar-backdrop.show { display: block; }

        body.sidebar-open { overflow: hidden; }

        /* RESPONSIVE */

        @media(max-width: 900px) {
            .mobile-menu-button { display: inline-flex; }

            .pegawai-navbar {
                height: 65px;
                min-height: 65px;
                padding: 0 17px;
            }

            .navbar-title,
            .navbar-right {
                display: none;
            }

            .pegawai-content { padding: 18px; }
        }

        @media(max-width: 520px) {
            .pegawai-content { padding: 15px 12px; }

            .pegawai-footer {
                flex-direction: column;
                padding: 13px 17px;
            }
        }
    </style>

    @stack('styles')

</head>

<body>

    <div class="pegawai-wrapper">

        @include('pegawai.layout.sidebar', [
            'unreadNotificationCount' => $unreadNotificationCount
        ])

        <div class="pegawai-main">

            @include('pegawai.layout.navbar', [
                'unreadNotificationCount' => $unreadNotificationCount
            ])

            <main class="pegawai-content">
                @yield('content')
            </main>

            @include('pegawai.layout.footer')

        </div>

    </div>

    <button
        type="button"
        class="pegawai-sidebar-backdrop"
        id="pegawaiSidebarBackdrop"
        aria-label="Tutup menu navigasi"
        aria-hidden="true">
    </button>

    <script>
        (() => {
            const sidebar = document.getElementById('pegawaiSidebar');
            const backdrop = document.getElementById('pegawaiSidebarBackdrop');
            const toggleButton = document.getElementById('sidebarToggle');

            const mobile = window.matchMedia('(max-width: 900px)');

            function syncSidebar(open) {
                const shouldOpen = Boolean(open && mobile.matches);

                sidebar?.classList.toggle('show', shouldOpen);
                backdrop?.classList.toggle('show', shouldOpen);

                backdrop?.setAttribute(
                    'aria-hidden',
                    shouldOpen ? 'false' : 'true'
                );

                document.body.classList.toggle(
                    'sidebar-open',
                    shouldOpen
                );

                toggleButton?.setAttribute(
                    'aria-expanded',
                    String(shouldOpen)
                );

                const icon = toggleButton?.querySelector('i');

                if (icon) {
                    icon.classList.toggle('fa-bars', !shouldOpen);
                    icon.classList.toggle('fa-xmark', shouldOpen);
                }
            }

            window.togglePegawaiSidebar = function() {
                syncSidebar(!sidebar?.classList.contains('show'));
            };

            window.closePegawaiSidebar = function() {
                syncSidebar(false);
            };

            toggleButton?.addEventListener('click', () => {
                window.togglePegawaiSidebar();
            });

            backdrop?.addEventListener('click', () => {
                window.closePegawaiSidebar();
            });

            sidebar?.querySelectorAll(
                '.sidebar-link, .pegawai-sidebar-notification'
            ).forEach(link => {
                link.addEventListener('click', () => {
                    window.closePegawaiSidebar();
                });
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    window.closePegawaiSidebar();
                }
            });

            mobile.addEventListener('change', () => {
                window.closePegawaiSidebar();
            });

            // =====================================
            // SEARCH MENU / NAVIGASI
            // =====================================

            const menuLinks = Array.from(
                sidebar?.querySelectorAll('.sidebar-link') ?? []
            );

            const normalize = value => value
                .toLocaleLowerCase('id-ID')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();

            document.querySelectorAll('.admin-menu-search').forEach(wrapper => {
                const input = wrapper.querySelector('.admin-menu-search-input');
                const results = wrapper.querySelector('.admin-menu-search-results');

                if (!input || !results) return;

                function getMatches() {
                    const keyword = normalize(input.value);

                    if (!keyword) return [];

                    return menuLinks.filter(link =>
                        normalize(link.textContent).includes(keyword)
                    );
                }

                function renderResults() {
                    results.replaceChildren();

                    if (!input.value.trim()) {
                        results.hidden = true;
                        return;
                    }

                    const matches = getMatches();

                    if (!matches.length) {
                        const empty = document.createElement('div');
                        empty.className = 'admin-search-empty';
                        empty.textContent = 'Menu tidak ditemukan';
                        results.appendChild(empty);
                    } else {
                        matches.slice(0, 8).forEach(link => {
                            const item = document.createElement('a');

                            item.href = link.href;
                            item.className = 'admin-search-result';
                            item.textContent = link.textContent.trim();

                            results.appendChild(item);
                        });
                    }

                    results.hidden = false;
                }

                input.addEventListener('input', renderResults);

                input.addEventListener('keydown', event => {
                    if (event.key === 'Escape') {
                        input.value = '';
                        results.hidden = true;
                    }

                    if (event.key === 'Enter') {
                        event.preventDefault();

                        const firstMatch = getMatches()[0];

                        if (firstMatch) {
                            window.location.href = firstMatch.href;
                        }
                    }
                });

                document.addEventListener('click', event => {
                    if (!wrapper.contains(event.target)) {
                        results.hidden = true;
                    }
                });
            });

            syncSidebar(false);
        })();
    </script>

    @stack('scripts')
    @include('notifications.push-client')

</body>
</html>
