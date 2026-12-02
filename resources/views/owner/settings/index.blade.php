@extends('owner.layout.app')

@section('title', 'Pengaturan Sistem')

@push('styles')
<style>
    .setting-heading{margin-bottom:20px}.setting-heading h1{margin:0;color:#1d3557;font-size:24px;font-weight:800}.setting-heading p{margin:6px 0 0;color:#8191a7;font-size:12px}
    .setting-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.setting-card{background:#fff;border:1px solid #e1e8f1;border-radius:13px;padding:19px;min-width:0}.setting-card h2{display:flex;align-items:center;gap:9px;margin:0 0 5px;color:#1d3557;font-size:14px;font-weight:800}.setting-card>p{margin:0 0 17px;color:#8796aa;font-size:10px;line-height:1.6}
    .setting-row{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:13px 0;border-top:1px solid #edf0f5}.setting-row:first-of-type{border-top:0}.setting-label strong{display:block;color:#344861;font-size:11px}.setting-label small{display:block;margin-top:4px;color:#91a0b5;font-size:9px;line-height:1.5}.setting-input{width:110px;height:39px;padding:0 10px;border:1px solid #dce5f1;border-radius:8px;font:inherit;font-size:12px;color:#24364f;background:#fff;text-align:right}.setting-unit{font-size:10px;color:#8191a7;min-width:38px}.setting-value{display:flex;align-items:center;gap:7px}.setting-badge{display:inline-flex;align-items:center;gap:5px;padding:6px 9px;border-radius:20px;background:#dcfce7;color:#087c47;font-size:9px;font-weight:800;white-space:nowrap}.setting-badge.locked{background:#f1f4f8;color:#66768a}.setting-switch{position:relative;display:inline-flex;align-items:center}.setting-switch input{width:40px;height:22px;accent-color:#315b99;cursor:pointer}.setting-footer{display:flex;justify-content:flex-end;gap:10px;margin-top:17px}.setting-save{display:inline-flex;align-items:center;gap:8px;padding:11px 17px;border:0;border-radius:8px;background:#315b99;color:#fff;font-size:11px;font-weight:700;cursor:pointer}.setting-save:hover{background:#244879}.setting-note{margin-top:15px;padding:12px 14px;border:1px solid #dce8f8;border-radius:9px;background:#f6f9fe;color:#63758d;font-size:10px;line-height:1.6}.setting-errors{margin-bottom:15px;padding:12px 14px;border-radius:8px;background:#fff1f1;color:#b42318;font-size:11px}
    @media(max-width:780px){.setting-grid{grid-template-columns:1fr}.setting-heading h1{font-size:21px}}
</style>
@endpush

@section('content')
<div class="setting-heading">
    <h1>Pengaturan Sistem</h1>
    <p>Atur parameter operasional Laundry Station. Aturan inti perhitungan tarif dan perlindungan reward tetap dikunci oleh sistem.</p>
</div>

@if($errors->any())
<div class="setting-errors"><strong>Pengaturan belum berhasil disimpan.</strong><ul style="margin:7px 0 0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form action="{{ route('owner.settings.update') }}" method="POST">
    @csrf
    @method('PUT')
    <div class="setting-grid">
        <section class="setting-card">
            <h2><i class="fa-solid fa-list-ol" style="color:#315b99"></i> Pengaturan Antrean</h2>
            <p>Aturan pemanggilan pelanggan dan distribusi antrean ke mesin.</p>
            <div class="setting-row">
                <div class="setting-label"><strong>Batas Waktu Konfirmasi Kedatangan</strong><small>Waktu yang diberikan kepada pelanggan setelah antrean dipanggil.</small></div>
                <div class="setting-value"><input class="setting-input" type="number" name="queue_grace_period" min="1" max="30" value="{{ old('queue_grace_period', $settings['queue_grace_period']) }}" required><span class="setting-unit">menit</span></div>
            </div>
            <div class="setting-row">
                <div class="setting-label"><strong>Alokasi Mesin Otomatis</strong><small>Sistem memanggil pelanggan berikutnya ketika mesin tersedia.</small></div>
                <div class="setting-value"><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> Aktif</span></div>
            </div>
        </section>

        <section class="setting-card">
            <h2><i class="fa-solid fa-gears" style="color:#315b99"></i> Pengaturan Mesin</h2>
            <p>Durasi standar menjadi acuan timer penggunaan mesin saat proses dimulai.</p>
            <div class="setting-row">
                <div class="setting-label"><strong>Durasi Standar Mesin Cuci</strong><small>Berlaku untuk tahap Washer dan Cuci Saja.</small></div>
                <div class="setting-value"><input class="setting-input" type="number" name="wash_duration" min="1" max="180" value="{{ old('wash_duration', $settings['wash_duration']) }}" required><span class="setting-unit">menit</span></div>
            </div>
            <div class="setting-row">
                <div class="setting-label"><strong>Durasi Standar Mesin Pengering</strong><small>Berlaku untuk tahap Dryer dan Kering Saja.</small></div>
                <div class="setting-value"><input class="setting-input" type="number" name="dry_duration" min="1" max="180" value="{{ old('dry_duration', $settings['dry_duration']) }}" required><span class="setting-unit">menit</span></div>
            </div>
        </section>

        <section class="setting-card">
            <h2><i class="fa-solid fa-shirt" style="color:#315b99"></i> Pengaturan Laundry</h2>
            <p>Parameter berat dan rumus harga inti diproteksi agar tidak berubah tanpa perubahan kode yang disengaja.</p>
            <div class="setting-row"><div class="setting-label"><strong>Berat Standar Paket Reguler</strong><small>Perhitungan paket menggunakan batas berat standar.</small></div><div class="setting-value"><strong>{{ $settings['regular_package_weight'] }} kg</strong><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> Terkunci</span></div></div>
            <div class="setting-row"><div class="setting-label"><strong>Batas Berat Laundry Koin</strong><small>Batas berat untuk satu kali penggunaan Self Service.</small></div><div class="setting-value"><strong>{{ $settings['coin_max_weight'] }} kg</strong><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> Terkunci</span></div></div>
            <div class="setting-note"><i class="fa-solid fa-shield-halved"></i> Rumus tarif per paket dan per kilogram tidak dapat diedit dari halaman pengaturan ini.</div>
        </section>

        <section class="setting-card">
            <h2><i class="fa-solid fa-gift" style="color:#315b99"></i> Pengaturan Stamp & Reward</h2>
            <p>Atur jumlah stamp yang dibutuhkan pelanggan untuk menukarkan satu voucher Cuci Saja gratis.</p>
            <div class="setting-row"><div class="setting-label"><strong>Ambang Penukaran Cuci Gratis</strong><small>Jumlah stamp untuk memperoleh satu voucher.</small></div><div class="setting-value"><input class="setting-input" type="number" name="stamp_reward_threshold" min="1" max="100" value="{{ old('stamp_reward_threshold', $settings['stamp_reward_threshold']) }}" required><span class="setting-unit">stamp</span></div></div>
            <div class="setting-row"><div class="setting-label"><strong>Batas Perolehan Stamp</strong><small>Maksimal satu stamp per pelanggan dalam satu hari WIB.</small></div><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> 1 stamp / hari</span></div>
            <div class="setting-row"><div class="setting-label"><strong>Transaksi Reward Gratis</strong><small>Transaksi yang menggunakan voucher tidak memperoleh stamp tambahan.</small></div><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> Tidak mendapat stamp</span></div>
        </section>

        <section class="setting-card" style="grid-column:1/-1">
            <h2><i class="fa-solid fa-money-bill-wave" style="color:#315b99"></i> Pengaturan Pembayaran</h2>
            <p>Pembayaran tunai tetap aktif. Pegawai wajib memverifikasi pembayaran sebelum proses penggunaan mesin dimulai.</p>
            <div class="setting-row"><div class="setting-label"><strong>Pembayaran Tunai (Cash)</strong><small>Kasir melakukan konfirmasi pembayaran dan mencatat petugas verifikasi pada transaksi.</small></div><div class="setting-value"><span class="setting-badge"><i class="fa-solid fa-check"></i> Aktif</span><span class="setting-badge locked"><i class="fa-solid fa-lock"></i> Verifikasi kasir wajib</span></div></div>
        </section>
    </div>
    <div class="setting-footer"><button class="setting-save" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button></div>
</form>
@endsection
