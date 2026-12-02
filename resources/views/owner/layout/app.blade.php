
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
    <title>@yield('title', 'Owner Dashboard') - Laundry Station</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { box-sizing: border-box; }

        html { min-height: 100%; }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: #f3f6fb;
            color: #24364f;
            overflow-x: hidden;
        }

        a { text-decoration: none; }

        .owner-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .owner-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .owner-navbar {
            position: sticky;
            top: 0;
            z-index: 80;
            background: #fff;
        }

        .owner-content {
            flex: 1;
            min-width: 0;
            padding: 25px;
        }

        .owner-footer {
            padding: 15px 25px;
            border-top: 1px solid #e5ebf3;
            background: white;
            color: #91a0b5;
            font-size: 11px;
            text-align: center;
        }

        .owner-card {
            background: white;
            border: 1px solid #e1e8f1;
            border-radius: 12px;
            padding: 20px;
        }

        .owner-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border: 0;
            border-radius: 7px;
            background: #315b99;
            color: white;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .owner-button:hover { background: #244879; }

        .owner-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 999;
            border: 0;
            padding: 0;
            background: rgba(15, 30, 50, .45);
            cursor: pointer;
        }

        .owner-overlay.show { display: block; }

        body.owner-sidebar-open { overflow: hidden; }

        @media(max-width: 900px) {
            .owner-content { padding: 17px; }
        }

        @media(max-width: 700px) {
            .owner-content { padding: 13px; }
            .owner-footer { padding: 13px 15px; }
        }
    </style>

    @stack('styles')
</head>

<body>

    <div class="owner-layout">

        @include('owner.layout.sidebar', [
            'unreadNotificationCount' => $unreadNotificationCount
        ])

        <div class="owner-main">

            @include('owner.layout.navbar', [
                'unreadNotificationCount' => $unreadNotificationCount
            ])

            <main class="owner-content">

                @if(session('success'))
                    <div style="padding:12px 15px;margin-bottom:15px;background:#dcfce7;color:#087c47;border-radius:8px;font-size:12px;">
                        <i class="fa-solid fa-circle-check mr-1"></i>
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div style="padding:12px 15px;margin-bottom:15px;background:#fee2e2;color:#b42318;border-radius:8px;font-size:12px;">
                        {{ session('error') }}
                    </div>
                @endif

                @if($currentUser && $currentUser->role === 'owner' && !$currentUser->hasVerifiedEmail() && !request()->routeIs('owner.profile.*'))
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:13px 16px;margin-bottom:16px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;font-size:12px;">
                        <div style="display:flex;align-items:flex-start;gap:10px;max-width:760px;">
                            <i class="fa-solid fa-envelope-circle-check" style="margin-top:2px;color:#d97706;"></i>
                            <div>
                                <strong>Dianjurkan memperbarui & memverifikasi email aktif Owner.</strong>
                                <div style="margin-top:2px;font-size:11px;color:#b45309;">
                                    @if($currentUser->hasLocalOrMissingEmail())
                                        Akun Anda masih memakai email lokal (<strong>{{ $currentUser->email ?: 'belum diisi' }}</strong>). Perbarui ke email aktif agar pemulihan password melalui email dapat digunakan.
                                    @else
                                        Email <strong>{{ $currentUser->email }}</strong> belum diverifikasi. Anda tetap dapat login, namun disarankan segera memverifikasinya.
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                            <a href="{{ route('owner.profile.index') }}"
                                style="display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border-radius:7px;background:#315b99;color:white;font-size:11px;font-weight:600;">
                                <i class="fa-solid fa-user-gear"></i> Perbarui & Verifikasi Email
                            </a>
                            @if(!$currentUser->hasLocalOrMissingEmail())
                                <form method="POST" action="{{ route('owner.profile.verification.send') }}" style="margin:0;">
                                    @csrf
                                    <button type="submit"
                                        style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:7px;border:1px solid #f59e0b;background:white;color:#92400e;font-size:11px;font-weight:600;cursor:pointer;">
                                        <i class="fa-solid fa-paper-plane"></i> Kirim Ulang Link
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

                @yield('content')

            </main>

            @include('owner.layout.footer')

        </div>
    </div>

    <button
        type="button"
        class="owner-overlay"
        id="ownerOverlay"
        aria-label="Tutup menu navigasi">
    </button>

    <script>
        (() => {
            const sidebar = document.getElementById('ownerMenu');
            const overlay = document.getElementById('ownerOverlay');
            const button = document.getElementById('ownerMenuButton');
            const mobile = window.matchMedia('(max-width: 900px)');

            function setSidebar(open) {
                if (!sidebar) return;

                const shouldOpen = Boolean(open && mobile.matches);

                sidebar.classList.toggle('show', shouldOpen);
                overlay?.classList.toggle('show', shouldOpen);

                document.body.classList.toggle(
                    'owner-sidebar-open',
                    shouldOpen
                );

                button?.setAttribute(
                    'aria-expanded',
                    String(shouldOpen)
                );

                const icon = button?.querySelector('i');

                if (icon) {
                    icon.classList.toggle('fa-bars', !shouldOpen);
                    icon.classList.toggle('fa-xmark', shouldOpen);
                }
            }

            button?.addEventListener('click', () => {
                setSidebar(!sidebar?.classList.contains('show'));
            });

            overlay?.addEventListener('click', () => {
                setSidebar(false);
            });

            sidebar?.querySelectorAll(
                '.sidebar-link, .owner-sidebar-notification'
            ).forEach(link => {
                link.addEventListener('click', () => setSidebar(false));
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') setSidebar(false);
            });

            mobile.addEventListener('change', () => setSidebar(false));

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

                    const keyword = input.value.trim();

                    if (!keyword) {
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
        })();
    </script>

    @stack('scripts')
    @include('notifications.push-client')

</body>
</html>
