<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Laundry Station</title>
    <style>
        body{font-family:Arial,sans-serif;color:#222;margin:24px;font-size:12px}h1{font-size:20px;margin:0 0 5px}p{margin:4px 0 18px;color:#555}.summary{display:flex;gap:20px;margin:16px 0 20px}.summary div{padding:10px 14px;border:1px solid #ddd;border-radius:6px;min-width:130px}.summary strong{display:block;font-size:16px;margin-top:5px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:8px;text-align:left}th{background:#f1f4f8}td.amount{text-align:right;white-space:nowrap}.toolbar{margin-bottom:15px}.toolbar button{padding:9px 14px;background:#315b99;color:white;border:0;border-radius:5px;cursor:pointer}@media print{body{margin:10mm}.toolbar{display:none}tr{page-break-inside:avoid}thead{display:table-header-group}}
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
    <h1>Laporan Transaksi Laundry Station</h1>
    <p>Periode {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} sampai {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</p>
    <div class="summary">
        <div>Total Transaksi<strong>{{ number_format($summary['total']) }}</strong></div>
        <div>Transaksi Selesai<strong>{{ number_format($summary['completed']) }}</strong></div>
        <div>Pembayaran Lunas<strong>{{ number_format($summary['paid']) }}</strong></div>
        <div>Total Pendapatan<strong>Rp{{ number_format($summary['revenue'],0,',','.') }}</strong></div>
    </div>
    <table>
        <thead><tr><th>No.</th><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Pembayaran</th><th>Total (Rp)</th></tr></thead>
        <tbody>
            @forelse($transactions as $i => $transaction)
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $transaction->transaction_code }}</td><td>{{ $transaction->user?->name ?? '-' }}</td>
                <td>{{ $transaction->service?->name ?? '-' }}</td><td>{{ optional($transaction->created_at)->format('d/m/Y H:i') }}</td>
                <td>{{ ucfirst(str_replace('_',' ', $transaction->status)) }}</td><td>{{ $transaction->payment_status === 'paid' ? 'Lunas' : 'Belum dibayar' }}</td>
                <td class="amount">{{ number_format((float)$transaction->total_amount,0,',','.') }}</td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <script>window.addEventListener('load',()=>setTimeout(()=>window.print(),350));</script>
</body>
</html>
