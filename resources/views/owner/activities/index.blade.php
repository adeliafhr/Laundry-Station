@extends('owner.layout.app')

@section('title', 'Log Aktivitas')

@push('styles')
<style>
    .activity-heading{margin-bottom:19px}.activity-heading h1{margin:0;color:#1d3557;font-size:24px;font-weight:800}.activity-heading p{margin:6px 0 0;color:#8191a7;font-size:12px}
    .activity-panel{background:#fff;border:1px solid #e1e8f1;border-radius:13px;padding:17px;margin-bottom:17px}
    .activity-filter{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr 1fr auto;gap:9px;align-items:end}
    .activity-filter label{display:block;margin-bottom:5px;color:#536780;font-size:10px;font-weight:700}
    .activity-input{width:100%;height:40px;border:1px solid #dce5f1;border-radius:8px;padding:0 10px;background:#fff;color:#24364f;font:inherit;font-size:11px}
    .activity-btn{height:40px;padding:0 14px;border:0;border-radius:8px;background:#315b99;color:#fff;font-weight:700;font-size:11px;cursor:pointer;white-space:nowrap}
    .activity-table-wrap{overflow-x:auto}.activity-table{width:100%;min-width:850px;border-collapse:collapse}.activity-table th{background:#f6f8fb;color:#536780;text-align:left;font-size:10px;padding:12px;white-space:nowrap}.activity-table td{padding:12px;border-bottom:1px solid #edf0f5;font-size:11px;color:#344861;vertical-align:top}.activity-table tr:last-child td{border:0}
    .activity-pill{display:inline-flex;padding:4px 8px;border-radius:20px;background:#edf3fb;color:#315b99;font-size:9px;font-weight:700;white-space:nowrap}.activity-pill.reward{background:#f0eaff;color:#7955b8}.activity-pill.machine{background:#fff3d6;color:#996300}.activity-pill.payment{background:#dcfce7;color:#087c47}
    .activity-meta{display:block;color:#91a0b5;font-size:9px;margin-top:4px}.activity-pagination nav p{display:none}.activity-pagination nav span,.activity-pagination nav a{font-size:11px!important}
    @media(max-width:1100px){.activity-filter{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:650px){.activity-filter{grid-template-columns:1fr 1fr}.activity-filter .search-field{grid-column:1/-1}.activity-filter button{grid-column:1/-1}.activity-heading h1{font-size:21px}}
</style>
@endpush

@section('content')
<div class="activity-heading">
    <h1>Log Aktivitas</h1>
    <p>Catatan aktivitas Owner dan Pegawai untuk membantu pemantauan operasional dan perubahan data.</p>
</div>

<div class="activity-panel">
    <form action="{{ route('owner.activities.index') }}" method="GET" class="activity-filter">
        <div class="search-field"><label for="search">Cari aktivitas</label><input id="search" class="activity-input" type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi atau IP..."></div>
        <div><label for="action">Jenis aktivitas</label><select id="action" class="activity-input" name="action"><option value="">Semua aktivitas</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(request('action')===$action)>{{ ucfirst(str_replace('.', ' · ', $action)) }}</option>@endforeach</select></div>
        <div><label for="user_id">Pengguna</label><select id="user_id" class="activity-input" name="user_id"><option value="">Semua pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string)request('user_id')===(string)$user->id)>{{ $user->name }} ({{ $user->role==='cashier'?'Pegawai':'Owner' }})</option>@endforeach</select></div>
        <div><label for="date_from">Dari tanggal</label><input id="date_from" class="activity-input" type="date" name="date_from" value="{{ request('date_from') }}"></div>
        <div><label for="date_to">Sampai tanggal</label><input id="date_to" class="activity-input" type="date" name="date_to" value="{{ request('date_to') }}"></div>
        <button class="activity-btn" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
    </form>
</div>

<div class="activity-panel">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:13px;flex-wrap:wrap">
        <strong style="font-size:13px;color:#1d3557">Riwayat Aktivitas</strong>
        <span style="font-size:10px;color:#8b9bb0">{{ $logs->total() }} aktivitas tercatat</span>
    </div>
    <div class="activity-table-wrap">
        <table class="activity-table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th><th>Alamat IP</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                @php
                    $group = str_starts_with($log->action, 'payment') ? 'payment' : (str_starts_with($log->action, 'machine') ? 'machine' : (str_starts_with($log->action, 'reward') ? 'reward' : ''));
                @endphp
                <tr>
                    <td style="white-space:nowrap">{{ $log->created_at->format('d/m/Y') }}<span class="activity-meta">{{ $log->created_at->format('H:i:s') }}</span></td>
                    <td><strong>{{ $log->user?->name ?? 'Pengguna dihapus' }}</strong><span class="activity-meta">{{ $log->user?->role==='cashier'?'Pegawai':'Owner / Sistem' }}</span></td>
                    <td><span class="activity-pill {{ $group }}">{{ ucfirst(str_replace('.', ' · ', $log->action)) }}</span></td>
                    <td>{{ $log->description ?? '-' }}
                        @if(!empty($log->properties))
                            <span class="activity-meta">Detail: {{ collect($log->properties)->map(fn($value,$key)=>$key . ': ' . (is_scalar($value)?$value:json_encode($value)))->implode(' · ') }}</span>
                        @endif
                    </td>
                    <td>{{ $log->ip_address ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;padding:35px;color:#91a0b5">Belum ada aktivitas yang sesuai dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="activity-pagination" style="padding-top:14px">{{ $logs->links() }}</div>
</div>
@endsection
