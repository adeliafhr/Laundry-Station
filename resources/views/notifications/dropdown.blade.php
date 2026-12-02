@php
    $notificationUser = auth()->user();

    $notificationRoutePrefix = match ($notificationUser?->role) {
        'owner' => 'owner.notifications.',
        'cashier' => 'cashier.notifications.',
        'customer' => 'customer.notifications.',
        default => 'notifications.',
    };

    $notificationUnreadCount = $unreadNotificationCount
        ?? ($notificationUser
            ? $notificationUser->notifications()->whereNull('read_at')->count()
            : 0);

    $latestNotifications = $notificationUser
        ? $notificationUser->notifications()->latest()->limit(5)->get()
        : collect();
@endphp

<div class="notification-popover" data-notification-popover>
    <button
        type="button"
        class="notification-popover-toggle"
        data-notification-toggle
        aria-label="Buka notifikasi"
        aria-expanded="false">
        <i class="fa-regular fa-bell"></i>

        @if($notificationUnreadCount > 0)
            <span class="notification-popover-badge">
                {{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}
            </span>
        @endif
    </button>

    <section class="notification-popover-panel" data-notification-panel hidden>
        <div class="notification-popover-header">
            <div>
                <strong>Notifikasi Terbaru</strong>
                <small>{{ $notificationUnreadCount }} belum dibaca</small>
            </div>

            @if($notificationUnreadCount > 0)
                <form action="{{ route($notificationRoutePrefix . 'read-all') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="notification-popover-read-all">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="notification-popover-list">
            @forelse($latestNotifications as $notification)
                <form
                    action="{{ route($notificationRoutePrefix . 'open', $notification->id) }}"
                    method="POST">
                    @csrf

                    <button
                        type="submit"
                        class="notification-popover-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                        <span class="notification-popover-item-icon">
                            <i class="fa-regular fa-bell"></i>
                        </span>

                        <span class="notification-popover-item-content">
                            <strong>{{ $notification->title }}</strong>
                            <span>{{ $notification->message }}</span>
                            <small>{{ $notification->created_at?->diffForHumans() }}</small>
                        </span>

                        @if(is_null($notification->read_at))
                            <span class="notification-popover-unread-dot"></span>
                        @endif
                    </button>
                </form>
            @empty
                <div class="notification-popover-empty">
                    <i class="fa-regular fa-bell-slash"></i>
                    <strong>Belum ada notifikasi</strong>
                    <span>Informasi terbaru akan muncul di sini.</span>
                </div>
            @endforelse
        </div>

        <a
            href="{{ route($notificationRoutePrefix . 'index') }}"
            class="notification-popover-footer">
            Lihat semua notifikasi
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </section>
</div>

<style>
    .notification-popover {
        position: relative;
        display: inline-flex;
        flex: 0 0 auto;
    }

    .notification-popover-toggle {
        position: relative;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e5ebf3;
        border-radius: 10px;
        background: #fff;
        color: #315b99;
        font-size: 16px;
        cursor: pointer;
        transition: background .2s ease;
    }

    .notification-popover-toggle:hover {
        background: #f3f7fd;
    }

    .notification-popover-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 19px;
        height: 19px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #fff;
        border-radius: 20px;
        background: #dc2626;
        color: #fff;
        font-size: 9px;
        font-weight: 700;
    }

    .notification-popover-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        z-index: 1500;
        width: min(370px, calc(100vw - 28px));
        overflow: hidden;
        border: 1px solid #e1e8f1;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 16px 38px rgba(26, 48, 78, .16);
    }

    .notification-popover-panel[hidden] {
        display: none !important;
    }

    .notification-popover-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 16px;
        border-bottom: 1px solid #edf1f6;
    }

    .notification-popover-header strong,
    .notification-popover-header small {
        display: block;
    }

    .notification-popover-header strong {
        color: #1d3557;
        font-size: 12px;
    }

    .notification-popover-header small {
        margin-top: 3px;
        color: #8193ad;
        font-size: 10px;
    }

    .notification-popover-read-all {
        border: 0;
        background: transparent;
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }

    .notification-popover-list {
        max-height: 360px;
        overflow-y: auto;
    }

    .notification-popover-item {
        width: 100%;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 14px;
        border: 0;
        border-bottom: 1px solid #edf1f6;
        background: #fff;
        text-align: left;
        cursor: pointer;
    }

    .notification-popover-item:hover,
    .notification-popover-item.is-unread {
        background: #f3f7fd;
    }

    .notification-popover-item-icon {
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #eaf1fc;
        color: #315b99;
        font-size: 13px;
    }

    .notification-popover-item-content {
        min-width: 0;
        flex: 1;
    }

    .notification-popover-item-content strong,
    .notification-popover-item-content span,
    .notification-popover-item-content small {
        display: block;
    }

    .notification-popover-item-content strong {
        margin-bottom: 3px;
        color: #1d3557;
        font-size: 11px;
    }

    .notification-popover-item-content span {
        display: -webkit-box;
        overflow: hidden;
        color: #64748b;
        font-size: 10px;
        line-height: 1.45;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .notification-popover-item-content small {
        margin-top: 5px;
        color: #94a3b8;
        font-size: 9px;
    }

    .notification-popover-unread-dot {
        width: 7px;
        height: 7px;
        flex: 0 0 7px;
        margin-top: 5px;
        border-radius: 50%;
        background: #315b99;
    }

    .notification-popover-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        padding: 28px 15px;
        color: #8193ad;
        text-align: center;
    }

    .notification-popover-empty i {
        margin-bottom: 5px;
        font-size: 24px;
    }

    .notification-popover-empty strong {
        color: #38516e;
        font-size: 11px;
    }

    .notification-popover-empty span {
        font-size: 10px;
    }

    .notification-popover-footer {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px;
        border-top: 1px solid #edf1f6;
        color: #315b99;
        font-size: 10px;
        font-weight: 700;
    }

    @media(max-width: 480px) {
        .notification-popover-panel {
            position: fixed;
            top: 70px;
            right: 12px;
        }
    }
</style>

<script>
    (() => {
        if (window.__laundryNotificationPopoverReady) return;
        window.__laundryNotificationPopoverReady = true;

        document.addEventListener('click', event => {
            const clickedToggle = event.target.closest('[data-notification-toggle]');
            const popovers = document.querySelectorAll('[data-notification-popover]');

            popovers.forEach(popover => {
                const panel = popover.querySelector('[data-notification-panel]');
                const toggle = popover.querySelector('[data-notification-toggle]');

                if (!panel || !toggle) return;

                if (clickedToggle && popover.contains(clickedToggle)) {
                    const shouldOpen = panel.hidden;
                    panel.hidden = !shouldOpen;
                    toggle.setAttribute('aria-expanded', String(shouldOpen));
                    return;
                }

                if (!popover.contains(event.target)) {
                    panel.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;

            document.querySelectorAll('[data-notification-popover]').forEach(popover => {
                const panel = popover.querySelector('[data-notification-panel]');
                const toggle = popover.querySelector('[data-notification-toggle]');

                if (panel) panel.hidden = true;
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            });
        });
    })();
</script>
