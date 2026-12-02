@extends(
auth()->user()->role === 'owner'
? 'owner.layout.app'
: (auth()->user()->role === 'cashier'
? 'pegawai.layout.app'
: 'customer.layout.app')
)

@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')

@section('content')
@php
    $notificationRoutePrefix = match(auth()->user()->role) {
        'owner' => 'owner.notifications.',
        'cashier' => 'cashier.notifications.',
        'customer' => 'customer.notifications.',
        default => 'notifications.',
    };
@endphp
<div class="notification-page">

    <div class="notification-header">
        <div>
            <h2>Notifikasi</h2>
            <p>Informasi terbaru mengenai aktivitas Laundry Station.</p>
        </div>

        @if($unreadCount > 0)
        <form
            action="{{ route($notificationRoutePrefix . 'read-all') }}"
            method="POST">
            @csrf
            @method('PATCH')

            <button type="submit" class="notification-read-all">
                <i class="fa-solid fa-check-double"></i>
                Tandai Semua Dibaca
            </button>
        </form>
        @endif
    </div>

    <div class="notification-summary">
        <div>
            <strong>{{ $unreadCount }}</strong>
            <span>Belum Dibaca</span>
        </div>

        <div>
            <strong>{{ $notifications->total() }}</strong>
            <span>Total Notifikasi</span>
        </div>
    </div>

    <div class="notification-list">

        @forelse($notifications as $notification)

        <form
            action="{{ route($notificationRoutePrefix . 'open', $notification->id) }}"
            method="POST">
            @csrf

            <button
                type="submit"
                class="notification-item
                    {{ $notification->read_at ? 'is-read' : 'is-unread' }}">

                <div class="notification-icon">
                    <i class="fa-solid fa-bell"></i>
                </div>

                <div class="notification-content">

                    <div class="notification-title">
                        {{ $notification->title }}

                        @if(is_null($notification->read_at))
                        <span class="unread-dot"></span>
                        @endif
                    </div>

                    <p>{{ $notification->message }}</p>

                    <small>
                        {{ $notification->created_at?->format('d M Y, H:i') }}
                    </small>

                </div>

                <div class="notification-action">
                    @if(data_get($notification->data, 'url'))
                    <i class="fa-solid fa-chevron-right"></i>
                    @elseif(is_null($notification->read_at))
                    <span>Baru</span>
                    @else
                    <i class="fa-solid fa-check"></i>
                    @endif
                </div>

            </button>
        </form>

        @empty

        <div class="notification-empty">
            <i class="fa-regular fa-bell-slash"></i>
            <strong>Belum Ada Notifikasi</strong>
            <p>Notifikasi terbaru akan muncul di sini.</p>
        </div>

        @endforelse

    </div>

    <div class="notification-pagination">
        {{ $notifications->links() }}
    </div>

</div>

@endsection

@push('styles')
<style>
    .notification-page {
        width: 100%;
        max-width: 1100px;
        margin: 0 auto;
    }

    .notification-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 22px;
        flex-wrap: wrap;
    }

    .notification-header h2 {
        font-size: 22px;
        font-weight: 700;
        color: #1d3557;
        margin: 0;
    }

    .notification-header p {
        font-size: 12px;
        color: #8193ad;
        margin-top: 5px;
    }

    .notification-read-all {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border: 1px solid #dce6f2;
        border-radius: 9px;
        background: white;
        color: #315b99;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }

    .notification-summary {
        display: flex;
        gap: 14px;
        margin-bottom: 20px;
    }

    .notification-summary>div {
        flex: 1;
        background: white;
        border: 1px solid #e0e8f2;
        border-radius: 12px;
        padding: 16px;
    }

    .notification-summary strong {
        display: block;
        color: #315b99;
        font-size: 22px;
    }

    .notification-summary span {
        font-size: 11px;
        color: #8193ad;
    }

    .notification-list {
        background: white;
        border: 1px solid #e0e8f2;
        border-radius: 14px;
        overflow: hidden;
    }

    .notification-item {
        display: flex;
        width: 100%;
        align-items: center;
        gap: 14px;
        padding: 17px;
        border: 0;
        border-bottom: 1px solid #edf1f6;
        text-align: left;
        cursor: pointer;
    }

    .notification-item:hover {
        background: #f7faff;
    }

    .notification-item.is-unread {
        background: #f0f6ff;
    }

    .notification-item.is-read {
        background: white;
    }

    .notification-icon {
        width: 40px;
        height: 40px;
        flex: none;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #eaf1fc;
        color: #315b99;
    }

    .notification-content {
        flex: 1;
        min-width: 0;
    }

    .notification-title {
        font-size: 12px;
        font-weight: 700;
        color: #1d3557;
    }

    .notification-content p {
        margin: 5px 0;
        font-size: 11px;
        color: #64748b;
    }

    .notification-content small {
        font-size: 10px;
        color: #94a3b8;
    }

    .notification-action {
        color: #8193ad;
        font-size: 11px;
    }

    .unread-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        margin-left: 5px;
        border-radius: 50%;
        background: #315b99;
    }

    .notification-empty {
        text-align: center;
        padding: 55px 15px;
        color: #8193ad;
    }

    .notification-empty i {
        display: block;
        font-size: 32px;
        margin-bottom: 12px;
    }

    .notification-empty strong {
        display: block;
        font-size: 13px;
        color: #38516e;
    }

    .notification-empty p {
        font-size: 11px;
    }

    .notification-pagination {
        padding: 18px 0;
    }

    @media(max-width:600px) {
        .notification-header {
            align-items: flex-start;
        }

        .notification-summary {
            gap: 8px;
        }

        .notification-item {
            padding: 13px;
        }
    }
</style>
@endpush