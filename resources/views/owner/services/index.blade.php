@extends('owner.layout.app')

@section('title', 'Manajemen Layanan')

@push('styles')
<style>
    .service-page {
        max-width: 100%;
    }

    .service-heading {
        margin-bottom: 22px;
    }

    .service-heading h1 {
        font-size: 27px;
        font-weight: 750;
        color: #1d3557;
        margin: 0 0 7px;
    }

    .service-heading p {
        font-size: 13px;
        color: #8193ad;
        margin: 0;
    }

    /* STATISTIK */

    .service-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .service-stat {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 13px;
        padding: 17px;
        min-width: 0;
    }

    .service-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .service-stat-label {
        font-size: 12px;
        color: #8293ad;
    }

    .service-stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: grid;
        place-items: center;
        background: #edf4ff;
        color: #315b99;
        flex-shrink: 0;
    }

    .service-stat-icon.green {
        background: #dcfce7;
        color: #079447;
    }

    .service-stat-value {
        font-size: 25px;
        font-weight: 750;
        color: #183454;
        margin-top: 10px;
    }

    .service-stat-value.green {
        color: #079447;
    }

    .service-stat-desc {
        font-size: 10px;
        color: #91a1b9;
        margin-top: 4px;
    }

    /* CARD TABEL */

    .service-card {
        background: white;
        border: 1px solid #e1e8f1;
        border-radius: 13px;
        overflow: hidden;
    }

    /* TOOLBAR */

    .service-toolbar {
        padding: 13px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid #edf0f5;
    }

    .service-filter-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        min-width: 0;
    }

    .service-input {
        height: 39px;
        padding: 0 12px;
        border: 1px solid #e0e7f1;
        border-radius: 7px;
        background: #f8faff;
        color: #24364f;
        font-family: inherit;
        font-size: 11px;
        outline: none;
    }

    .service-input:focus {
        border-color: #315b99;
        background: white;
    }

    .service-search {
        width: 220px;
        min-width: 120px;
    }

    .service-filter {
        width: 135px;
        flex-shrink: 0;
    }

    .service-button {
        height: 39px;
        padding: 0 14px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 650;
        cursor: pointer;
        white-space: nowrap;
        border: 1px solid #dce5f2;
        background: white;
        color: #315b99;
    }

    .service-button.primary {
        background: #315b99;
        color: white;
        border-color: #315b99;
    }

    .service-button.primary:hover {
        background: #244879;
    }

    .service-button:hover:not(.primary) {
        background: #f2f6fc;
    }

    /* TABEL */

    .service-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .service-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 650px;
    }

    .service-table th {
        padding: 12px 13px;
        text-align: left;
        background: #f7f9fc;
        color: #526780;
        font-size: 10px;
        font-weight: 650;
        border-bottom: 1px solid #e8edf4;
        white-space: nowrap;
    }

    .service-table td {
        padding: 13px;
        font-size: 11px;
        color: #344a64;
        border-bottom: 1px solid #edf0f5;
        vertical-align: middle;
    }

    .service-table tr:last-child td {
        border-bottom: none;
    }

    .service-table tbody tr:hover {
        background: #fafcff;
    }

    .service-name {
        font-weight: 650;
        color: #1d3557;
    }

    .service-type {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        background: #eaf1ff;
        color: #315b99;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .service-type.coin {
        background: #fff3df;
        color: #b7791f;
    }

    .service-price {
        font-weight: 650;
        color: #1d3557;
        white-space: nowrap;
    }

    .service-status {
        display: inline-block;
        padding: 5px 11px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 650;
    }

    .service-status.active {
        background: #dcfce7;
        color: #078447;
    }

    .service-status.inactive {
        background: #feecec;
        color: #c53030;
    }

    .service-actions {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 6px;
        white-space: nowrap;
    }

    .service-action-btn {
        height: 32px;
        min-width: 37px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e0e7f1;
        border-radius: 7px;
        background: white;
        color: #315b99;
        font-family: inherit;
        font-size: 10px;
        cursor: pointer;
    }

    .service-action-btn:hover {
        background: #edf4ff;
    }

    .service-action-btn.danger {
        color: #dc3545;
        border-color: #e0e7f1;
    }

    .service-action-btn.danger:hover {
        background: #fff0f0;
        border-color: #fecaca;
    }

    .service-table th:last-child,
    .service-table td:last-child {
        text-align: left;
        width: 125px;
    }

    .service-table-footer {
        padding: 12px 13px;
        border-top: 1px solid #edf0f5;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        font-size: 10px;
        color: #8193ad;
    }

    .service-pagination {
        padding: 12px;
        display: flex;
        justify-content: flex-end;
    }

    /* MODAL */

    .service-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1000;
        background: rgba(20, 35, 55, .48);
        align-items: center;
        justify-content: center;
        padding: 18px;
    }

    .service-modal.show {
        display: flex;
    }

    .service-modal-content {
        width: 100%;
        max-width: 520px;
        max-height: 90vh;
        overflow-y: auto;
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 15px 45px rgba(20, 35, 55, .18);
    }

    .service-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 22px;
    }

    .service-modal-header h2 {
        font-size: 21px;
        color: #1d3557;
        margin: 0 0 6px;
    }

    .service-modal-header p {
        font-size: 12px;
        color: #8a9bb3;
        margin: 0;
    }

    .service-modal-close {
        border: none;
        background: none;
        color: #8a9bb3;
        font-size: 23px;
        cursor: pointer;
    }

    .service-form-group {
        margin-bottom: 17px;
    }

    .service-form-group label {
        display: block;
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 650;
        color: #40546e;
    }

    .service-form-control {
        width: 100%;
        height: 44px;
        padding: 0 12px;
        border: 1px solid #dce5f2;
        border-radius: 8px;
        font-family: inherit;
        font-size: 12px;
        color: #24364f;
        background: white;
        outline: none;
    }

    .service-form-control:focus {
        border-color: #315b99;
    }

    .service-form-hint {
        display: block;
        margin-top: 6px;
        color: #91a1b9;
        font-size: 10px;
    }

    .service-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 24px;
    }

    .service-alert {
        padding: 12px 15px;
        border-radius: 9px;
        margin-bottom: 17px;
        font-size: 12px;
    }

    .service-alert.success {
        background: #dcfce7;
        color: #087c47;
    }

    .service-alert.error {
        background: #feecec;
        color: #b42318;
    }

    .service-empty {
        padding: 35px;
        text-align: center;
        color: #91a1b9;
        font-size: 12px;
    }

    @media(max-width: 1000px) {
        .service-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 700px) {
        .service-heading h1 {
            font-size: 22px;
        }

        .service-toolbar {
            align-items: stretch;
            flex-direction: column;
        }

        .service-filter-form {
            flex-wrap: wrap;
        }

        .service-search {
            width: 100%;
            flex-basis: 100%;
        }

        .service-filter {
            flex: 1;
            width: auto;
        }

        .service-toolbar>.service-button {
            align-self: flex-start;
        }
    }

    @media(max-width: 420px) {
        .service-stats {
            gap: 8px;
        }

        .service-stat {
            padding: 12px;
        }

        .service-stat-label {
            font-size: 10px;
        }
    }
</style>
@endpush

@section('content')

<div class="service-page">

    {{-- JUDUL --}}

    <div class="service-heading">
        <h1>Manajemen Layanan</h1>
        <p>Kelola daftar layanan dan harga Laundry Station.</p>
    </div>

    {{-- NOTIFIKASI --}}

    @if($errors->any())
    <div class="service-alert error">
        <strong>Data belum berhasil disimpan.</strong>
        <ul style="margin:7px 0 0;padding-left:18px;">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($errors->any())
    <div class="service-alert error">
        <strong>Data belum berhasil disimpan.</strong>
        <ul style="margin:7px 0 0;padding-left:18px;">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- STATISTIK --}}

    <div class="service-stats">

        <div class="service-stat">
            <div class="service-stat-top">
                <span class="service-stat-label">Total Layanan</span>
                <span class="service-stat-icon">
                    <i class="fa-solid fa-shirt"></i>
                </span>
            </div>
            <div class="service-stat-value">{{ $totalServices }}</div>
            <div class="service-stat-desc">Paket terdaftar di katalog</div>
        </div>

        <div class="service-stat">
            <div class="service-stat-top">
                <span class="service-stat-label">Laundry Reguler</span>
                <span class="service-stat-icon">
                    <i class="fa-solid fa-box-archive"></i>
                </span>
            </div>
            <div class="service-stat-value">{{ $regularServices }}</div>
            <div class="service-stat-desc">Layanan Drop Off</div>
        </div>

        <div class="service-stat">
            <div class="service-stat-top">
                <span class="service-stat-label">Self Service / Koin</span>
                <span class="service-stat-icon">
                    <i class="fa-solid fa-coins"></i>
                </span>
            </div>
            <div class="service-stat-value">{{ $coinServices }}</div>
            <div class="service-stat-desc">Layanan mandiri</div>
        </div>

        <div class="service-stat">
            <div class="service-stat-top">
                <span class="service-stat-label">Layanan Aktif</span>
                <span class="service-stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="service-stat-value green">{{ $activeServices }}</div>
            <div class="service-stat-desc">Tampil di kasir dan pelanggan</div>
        </div>

    </div>

    {{-- TABEL DAN TOOLBAR --}}

    <div class="service-card">

        <div class="service-toolbar">

            <form action="{{ route('owner.services.index') }}"
                method="GET"
                class="service-filter-form">

                <input
                    type="text"
                    name="search"
                    class="service-input service-search"
                    placeholder="Cari nama layanan..."
                    value="{{ request('search') }}">

                <select name="type" class="service-input service-filter">
                    <option value="">Semua Tipe</option>
                    <option value="regular" {{ request('type') === 'regular' ? 'selected' : '' }}>
                        Laundry Reguler
                    </option>
                    <option value="coin" {{ request('type') === 'coin' ? 'selected' : '' }}>
                        Self Service
                    </option>
                </select>

                <select name="status" class="service-input service-filter">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                        Aktif
                    </option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                        Nonaktif
                    </option>
                </select>

                <button type="submit" class="service-button">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari
                </button>

            </form>

            <button type="button"
                class="service-button primary"
                onclick="openServiceCreate()">
                <i class="fa-solid fa-plus"></i>
                Tambah Layanan
            </button>

        </div>

        {{-- TABEL --}}

        <div class="service-table-wrapper">

            <table class="service-table">

                <thead>
                    <tr>
                        <th>Nama Layanan</th>
                        <th>Tipe</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($services as $service)

                    <tr>

                        <td>
                            <span class="service-name">
                                {{ $service->name }}
                            </span>
                        </td>

                        <td>
                            <span class="service-type {{ $service->type === 'coin' ? 'coin' : '' }}">
                                {{ $service->type === 'regular' ? 'Laundry Reguler' : 'Self Service' }}
                            </span>
                        </td>

                        <td>
                            <span class="service-price">
                                Rp{{ number_format($service->price, 0, ',', '.') }}
                            </span>
                        </td>

                        <td>
                            @if($service->is_active)
                            <span class="service-status active">Aktif</span>
                            @else
                            <span class="service-status inactive">Nonaktif</span>
                            @endif
                        </td>

                        <td>

                            <div class="service-actions">

                                {{-- EDIT --}}
                                <button
                                    type="button"
                                    class="service-action-btn"
                                    data-id="{{ $service->id }}"
                                    data-name="{{ $service->name }}"
                                    data-type="{{ $service->type }}"
                                    data-price="{{ $service->price }}"
                                    data-url="{{ route('owner.services.update', $service) }}"
                                    onclick="openServiceEdit(this)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                {{-- AKTIF / NONAKTIF --}}
                                <form action="{{ route('owner.services.status', $service) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin mengubah status layanan ini?')">

                                    @csrf
                                    @method('PATCH')

                                    <input
                                        type="hidden"
                                        name="is_active"
                                        value="{{ $service->is_active ? 0 : 1 }}">

                                    <button type="submit"
                                        class="service-action-btn {{ $service->is_active ? 'danger' : '' }}"
                                        title="{{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">

                                        <i class="fa-solid {{ $service->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                    </button>

                                </form>

                                {{-- HAPUS --}}
                                <form action="{{ route('owner.services.destroy', $service) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus layanan {{ addslashes($service->name) }}? Data yang sudah dihapus tidak dapat dikembalikan.')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="service-action-btn danger"
                                        title="Hapus layanan">

                                        <i class="fa-solid fa-trash"></i>

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="5">
                            <div class="service-empty">
                                <i class="fa-solid fa-shirt"
                                    style="font-size:28px;margin-bottom:10px;"></i>

                                <p>Belum ada layanan yang ditemukan.</p>
                            </div>
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="service-table-footer">
            <span>
                Menampilkan {{ $services->firstItem() ?? 0 }}–{{ $services->lastItem() ?? 0 }}
                dari {{ $services->total() }} layanan
            </span>
        </div>

        @if($services->hasPages())
        <div class="service-pagination">
            {{ $services->links() }}
        </div>
        @endif

    </div>

</div>


{{-- ==========================================
     MODAL TAMBAH / EDIT LAYANAN
========================================== --}}

<div class="service-modal" id="serviceModal">

    <div class="service-modal-content">

        <div class="service-modal-header">

            <div>
                <h2 id="serviceModalTitle">Tambah Layanan</h2>
                <p id="serviceModalDescription">
                    Lengkapi informasi layanan Laundry Station.
                </p>
            </div>

            <button type="button"
                class="service-modal-close"
                onclick="closeServiceModal()">
                &times;
            </button>

        </div>

        <form id="serviceForm"
            action="{{ route('owner.services.store') }}"
            method="POST">

            @csrf

            <input type="hidden" name="_method" id="serviceMethod" value="POST" disabled>

            <div class="service-form-group">

                <label for="serviceName">Nama Layanan *</label>

                <input
                    type="text"
                    id="serviceName"
                    name="name"
                    class="service-form-control"
                    placeholder="Contoh: Cuci Kering Lipat"
                    maxlength="100"
                    required>

            </div>

            <div class="service-form-group">

                <label for="serviceType">Tipe Layanan *</label>

                <select
                    id="serviceType"
                    name="type"
                    class="service-form-control"
                    required>
                    <option value="">Pilih Tipe Layanan</option>
                    <option value="regular">Laundry Reguler</option>
                    <option value="coin">Self Service / Koin</option>
                </select>

            </div>

            <div class="service-form-group">

                <label for="servicePrice">Harga Layanan (Rp) *</label>

                <input
                    type="number"
                    id="servicePrice"
                    name="price"
                    class="service-form-control"
                    placeholder="Contoh: 30000"
                    min="0"
                    max="9999999999.99"
                    step="0.01"
                    required>

                <span class="service-form-hint">
                    Masukkan harga dalam Rupiah tanpa tanda titik.
                </span>

            </div>

            <div class="service-modal-footer">

                <button type="button"
                    class="service-button"
                    onclick="closeServiceModal()">
                    Batal
                </button>

                <button type="submit"
                    class="service-button primary">

                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan

                </button>

            </div>

        </form>

    </div>

</div>

@endsection


@push('scripts')
<script>
    const serviceModal = document.getElementById('serviceModal');
    const serviceForm = document.getElementById('serviceForm');
    const serviceMethod = document.getElementById('serviceMethod');

    const serviceName = document.getElementById('serviceName');
    const serviceType = document.getElementById('serviceType');
    const servicePrice = document.getElementById('servicePrice');

    // ==========================================
    // TAMBAH LAYANAN
    // ==========================================

    function openServiceCreate() {

        serviceForm.reset();

        serviceForm.action = @json(route('owner.services.store'));

        serviceMethod.disabled = true;
        serviceMethod.value = 'POST';

        document.getElementById('serviceModalTitle').textContent =
            'Tambah Layanan';

        document.getElementById('serviceModalDescription').textContent =
            'Tambahkan layanan baru ke katalog Laundry Station.';

        serviceModal.classList.add('show');

        serviceName.focus();
    }

    // ==========================================
    // EDIT LAYANAN
    // ==========================================

    function openServiceEdit(button) {

        serviceForm.reset();

        serviceForm.action = button.dataset.url;

        serviceMethod.disabled = false;
        serviceMethod.value = 'PUT';

        serviceName.value = button.dataset.name;
        serviceType.value = button.dataset.type;
        servicePrice.value = button.dataset.price;

        document.getElementById('serviceModalTitle').textContent =
            'Edit Layanan';

        document.getElementById('serviceModalDescription').textContent =
            'Perbarui informasi layanan Laundry Station.';

        serviceModal.classList.add('show');

        serviceName.focus();
    }

    // ==========================================
    // TUTUP MODAL
    // ==========================================

    function closeServiceModal() {
        serviceModal.classList.remove('show');
    }

    serviceModal.addEventListener('click', function(event) {
        if (event.target === serviceModal) {
            closeServiceModal();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeServiceModal();
        }
    });
</script>
@endpush