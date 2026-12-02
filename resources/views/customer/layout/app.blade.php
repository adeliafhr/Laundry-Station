<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Customer Portal') | Laundry Station</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --ls-primary:#315b99; --ls-primary-dark:#244879; --ls-bg:#f2f6fc;
            --ls-border:#dfe8f4; --ls-muted:#8193ad; --ls-ink:#183153;
        }
        * { box-sizing:border-box; }
        html { min-height:100%; }
        body { margin:0; min-height:100vh; background:var(--ls-bg); color:var(--ls-ink); font-family:'Poppins',sans-serif; }
        a { text-decoration:none; }
        button,input,select,textarea { font:inherit; }
        .ls-main { width:100%; max-width:1760px; margin:0 auto; padding:24px clamp(16px,3.2vw,54px) 18px; }
        .ls-card { background:#fff; border:1px solid var(--ls-border); border-radius:16px; box-shadow:0 4px 16px rgba(32,65,110,.035); }
        .ls-muted { color:var(--ls-muted); }
        .ls-primary { color:var(--ls-primary); }
        .ls-button { display:inline-flex; align-items:center; justify-content:center; gap:9px; border:0; border-radius:10px; background:var(--ls-primary); color:#fff; padding:11px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:.2s; }
        .ls-button:hover { background:var(--ls-primary-dark); color:#fff; transform:translateY(-1px); }
        .ls-button:disabled { opacity:.55; cursor:not-allowed; transform:none; }
        .ls-outline { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:1px solid var(--ls-border); border-radius:10px; padding:10px 15px; background:#fff; color:var(--ls-primary); font-size:12px; font-weight:600; }
        .ls-input { width:100%; border:1px solid #d5dfec; border-radius:9px; background:#fff; padding:10px 12px; color:var(--ls-ink); outline:none; font-size:12px; }
        .ls-input:focus { border-color:#6c91c5; box-shadow:0 0 0 3px rgba(49,91,153,.1); }
        .ls-section-title { margin:0; font-size:16px; font-weight:600; color:var(--ls-ink); }
        .ls-section-subtitle { margin:4px 0 0; font-size:11px; color:var(--ls-muted); }
        .ls-badge { display:inline-flex; align-items:center; border-radius:999px; padding:5px 10px; background:#eaf1fc; color:var(--ls-primary); font-size:10px; font-weight:600; white-space:nowrap; }
        .ls-empty { padding:30px 14px; text-align:center; color:var(--ls-muted); }
        .ls-empty i { display:block; margin-bottom:10px; color:#b9d4f8; font-size:30px; }
        .ls-empty strong { display:block; color:#38516e; font-size:13px; margin-bottom:4px; }
        @media(max-width:768px) { .ls-main { padding:17px 14px 22px; } }
    </style>
    @stack('styles')
</head>
<body>
    @include('customer.layout.navbar')

    <main class="ls-main">
        @if(session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                <i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <i class="fa-solid fa-circle-exclamation mr-2"></i>{{ session('error') }}
            </div>
        @endif
        @yield('content')
    </main>

    @include('customer.layout.footer')
    @stack('scripts')
    @include('notifications.push-client')
</body>
</html>
