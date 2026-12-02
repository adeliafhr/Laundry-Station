@extends('owner.layout.app')

@section('title', 'Laporan Transaksi')

@push('styles')
<style>
    .report-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    .report-heading h1{margin:0;color:#1d3557;font-size:24px;font-weight:800}
    .report-heading p{margin:6px 0 0;color:#8191a7;font-size:12px}
    .report-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:18px}
    .report-stat,.report-panel{background:#fff;border:1px solid #e1e8f1;border-radius:13px}
    .report-stat{padding:16px;min-width:0}
    .report-stat small{display:block;color:#8291a6;font-size:11px}
    .report-stat strong{display:block;margin-top:8px;color:#1d3557;font-size:22px;font-weight:800}
    .report-stat span{display:block;margin-top:4px;color:#8b9bb0;font-size:10px}
    .report-panel{padding:18px;margin-bottom:18px}
    .report-panel h2{font-size:14px;font-weight:800;color:#1d3557;margin:0 0 14px}
    .report-filter{display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end}
    .report-filter label{display:block;margin-bottom:6px;font-size:11px;color:#536780;font-weight:700}
    .report-input{width:100%;height:41px;border:1px solid #dce5f1;border-radius:8px;padding:0 11px;font:inherit;font-size:12px;background:#fff;color:#24364f}
    .report-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:41px;padding:0 14px;border:0;border-radius:8px;background:#315b99;color:#fff;font-size:11px;font-weight:700;cursor:pointer}
    .report-btn.light{background:#edf3fb;color:#315b99}
    .report-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
    .report-table-wrap{overflow-x:auto}
    .report-table{width:100%;min-width:850px;border-collapse:collapse}
    .report-table th{padding:12px;background:#f6f8fb;color:#536780;text-align:left;font-size:10px;white-space:nowrap}
    .report-table td{padding:12px;border-bottom:1px solid #edf0f5;color:#344861;font-size:11px;vertical-align:middle}
    .report-table tr:last-child td{border-bottom:0}
    .report-badge{display:inline-flex;padding:4px 8px;border-radius:20px;font-size:9px;font-weight:700;background:#edf3fb;color:#315b99;white-space:nowrap}
    .report-badge.paid{background:#dcfce7;color:#087c47}.report-badge.unpaid{background:#fff3d6;color:#9a6700}
    .report-pagination{padding-top:14px}
    .report-pagination nav p{display:none}
    .report-pagination nav span,.report-pagination nav a{font-size:11px!important}
    @media(max-width:1000px){.report-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:650px){.report-heading h1{font-size:21px}.report-grid{gap:9px}.report-stat{padding:13px}.report-stat strong{font-size:18px}.report-filter{grid-template-columns:1fr}.report-filter button{width:100%}.report-panel{padding:14px}}
</style>
@endpush

@section('content')
<div class="report-heading">
    <div>
        <h1>Laporan Transaksi</h1>
        <p>Pantau jumlah transaksi dan pendapatan berdasarkan periode harian, mingguan, bulanan, atau rentang tanggal pilihan.</p>
    </div>
    <span class="report-badge">Data berdasarkan tanggal transaksi</span>
</div>

<div class="report-grid">
    <div class="report-stat"><small>Transaksi Hari Ini</small><strong>{{ number_format($dailySummary['total']) }}</strong><span>Pendapatan Rp{{ number_format($dailySummary['revenue'], 0, ',', '.') }}</span></div>
    <div class="report-stat"><small>Transaksi Minggu Ini</small><strong>{{ number_format($weeklySummary['total']) }}</strong><span>Pendapatan Rp{{ number_format($weeklySummary['revenue'], 0, ',', '.') }}</span></div>
    <div class="report-stat"><small>Transaksi Bulan Ini</small><strong>{{ number_format($monthlySummary['total']) }}</strong><span>Pendapatan Rp{{ number_format($monthlySummary['revenue'], 0, ',', '.') }}</span></div>
    <div class="report-stat"><small>Transaksi Periode Dipilih</small><strong>{{ number_format($periodSummary['total']) }}</strong><span>Pendapatan Rp{{ number_format($periodSummary['revenue'], 0, ',', '.') }}</span></div>
</div>

<div class="report-panel">
    <h2><i class="fa-solid fa-calendar-days mr-1"></i> Filter Periode Laporan</h2>
    <form method="GET" action="{{ route('owner.reports.index') }}" class="report-filter">
        <div><label for="date_from">Tanggal Mulai</label><input class="report-input" type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" required></div>
        <div><label for="date_to">Tanggal Akhir</label><input class="report-input" type="date" id="date_to" name="date_to" value="{{ $dateTo }}" min="{{ $dateFrom }}" required></div>
        <button class="report-btn" type="submit"><i class="fa-solid fa-filter"></i> Terapkan Filter</button>
    </form>
    <div class="report-actions">
        <a class="report-btn light" href="{{ route('owner.reports.excel', ['date_from' => $dateFrom, 'date_to' => $dateTo]) }}"><i class="fa-solid fa-file-excel"></i> Ekspor Excel (CSV)</a>
        <a class="report-btn light" target="_blank" href="{{ route('owner.reports.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo]) }}"><i class="fa-solid fa-file-pdf"></i> Cetak / Simpan PDF</a>
    </div>
    <p style="margin:9px 0 0;color:#8b9bb0;font-size:10px">File Excel diunduh dalam format CSV UTF-8 yang dapat dibuka melalui Microsoft Excel. Untuk PDF, pilih tujuan “Save as PDF” pada dialog cetak browser.</p>
</div>

<div class="report-panel">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <h2 style="margin:0">Daftar Transaksi</h2>
        <span style="font-size:10px;color:#8392a7">{{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} – {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</span>
    </div>
    <div class="report-table-wrap">
        <table class="report-table">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Pembayaran</th><th>Total</th></tr></thead>
            <tbody>
                @forelse($transactions as $transaction)
                <tr>
                    <td><strong>{{ $transaction->transaction_code }}</strong></td>
                    <td>{{ $transaction->user?->name ?? '-' }}</td>
                    <td>{{ $transaction->service?->name ?? '-' }}<br><small style="color:#93a1b4">{{ $transaction->service?->type === 'coin' ? 'Koin' : 'Reguler' }}</small></td>
                    <td>{{ optional($transaction->created_at)->format('d/m/Y H:i') }}</td>
                    <td><span class="report-badge">{{ ucfirst(str_replace('_',' ', $transaction->status)) }}</span></td>
                    <td><span class="report-badge {{ $transaction->payment_status === 'paid' ? 'paid' : 'unpaid' }}">{{ $transaction->payment_status === 'paid' ? 'Lunas' : 'Belum dibayar' }}</span></td>
                    <td><strong>Rp{{ number_format((float)$transaction->total_amount,0,',','.') }}</strong></td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;padding:35px;color:#91a0b5">Belum ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="report-pagination">{{ $transactions->links() }}</div>
</div>
@endsection
