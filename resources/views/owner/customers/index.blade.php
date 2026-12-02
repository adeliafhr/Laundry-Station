@extends('owner.layout.app')

@section('title', 'Manajemen Pelanggan')

@push('styles')
<style>
    .management-card {
        background: white;
        border: 1px solid #e1e9f3;
        border-radius: 14px;
    }

    .management-stat {
        background: white;
        border: 1px solid #e1e9f3;
        border-radius: 13px;
        padding: 16px;
    }

    .management-stat .icon {
        width: 36px;
        height: 36px;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: #edf4ff;
        color: #315b99;
    }

    .management-table th {
        background: #f7f9fc;
        color: #526780;
        font-weight: 600;
        white-space: nowrap;
    }

    .management-table th,
    .management-table td {
        padding: 12px;
        border-bottom: 1px solid #edf0f5;
        text-align: left;
        font-size: 12px;
    }

    .management-table tr:last-child td {
        border-bottom: 0;
    }

    .management-badge {
        display: inline-flex;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .badge-active {
        background: #dcfce7;
        color: #087c47;
    }

    .badge-inactive {
        background: #fee2e2;
        color: #b42318;
    }

    .badge-stamp {
        background: #eaf1fc;
        color: #315b99;
    }

    .badge-reward {
        background: #dcfce7;
        color: #087c47;
    }

    .management-modal {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, .48);
    }

    .management-modal.show {
        display: flex;
    }

    .management-modal-content {
        width: 100%;
        max-width: 490px;
        max-height: 90vh;
        overflow-y: auto;
        background: white;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .16);
    }

    .management-input {
        width: 100%;
        border: 1px solid #dce5f0;
        border-radius: 9px;
        padding: 10px 12px;
        font-size: 12px;
        outline: none;
    }

    .management-input:focus {
        border-color: #315b99;
    }

    .management-label {
        display: block;
        margin-bottom: 6px;
        font-size: 11px;
        font-weight: 600;
        color: #344861;
    }

    .management-button {
        background: #315b99;
        color: white;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 11px;
        font-weight: 600;
    }

    .management-button:hover {
        background: #254a82;
    }

    .management-secondary {
        border: 1px solid #dce5f0;
        border-radius: 8px;
        padding: 9px 13px;
        font-size: 11px;
    }

    @media(max-width: 700px) {
        .table-wrapper {
            overflow-x: auto;
        }

        .management-table {
            min-width: 750px;
        }
    }

    /* Toolbar pelanggan */
    .customer-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 16px;
        border-bottom: 1px solid #edf0f5;
    }

    .customer-toolbar-form {
        display: flex;
        align-items: center;
        flex: 1 1 650px;
        min-width: 0;
        flex-wrap: wrap;
        gap: 10px;
    }

    .customer-search {
        width: 300px;
        max-width: 100%;
        flex: 1 1 260px;
    }

    .customer-search .management-input {
        padding-left: 36px;
    }

    .customer-filter {
        width: 145px !important;
        flex: 0 0 145px;
    }

    .customer-toolbar .management-input,
    .customer-toolbar .management-secondary,
    .customer-add-button {
        height: 42px;
    }

    .customer-toolbar .management-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 16px;
        white-space: nowrap;
    }

    .customer-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 16px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Tombol aksi pelanggan */
    .customer-action-group {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
    }

    .customer-action-group form {
        display: flex;
        margin: 0;
    }

    .customer-action-btn {
        width: 38px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #dce5f0;
        border-radius: 8px;
        background: white;
        color: #315b99;
        font-size: 12px;
        cursor: pointer;
        transition: .2s;
    }

    .customer-action-btn:hover {
        background: #f0f4fb;
    }

    .customer-action-btn.danger {
        color: #dc3545;
    }

    .customer-action-btn:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    @media(max-width: 700px) {
        .customer-toolbar-form {
            flex-basis: 100%;
            width: 100%;
        }

        .customer-search {
            flex-basis: 100%;
        }

        .customer-filter {
            flex: 1 1 130px;
            width: auto !important;
        }

        .customer-add-button {
            width: 100%;
        }
    }


    /* FIX LAYOUT TOOLBAR: cegah search/filter melebar keluar card */
    .customer-toolbar {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-width: 0;
    }

    .customer-toolbar-form {
        display: grid !important;
        grid-template-columns: minmax(220px, 1fr) 155px auto;
        align-items: center;
        gap: 10px;
        width: 100%;
        min-width: 0;
        flex: initial !important;
    }

    .customer-search {
        width: 100% !important;
        min-width: 0;
        max-width: none;
        flex: initial !important;
    }

    .customer-toolbar .management-input {
        display: block;
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100%;
        height: 42px;
    }

    .customer-toolbar .customer-filter {
        width: 100% !important;
        min-width: 0 !important;
        flex: initial !important;
    }

    .customer-toolbar .management-secondary {
        width: auto;
        min-width: 72px;
        height: 42px;
        padding: 0 16px;
        white-space: nowrap;
    }

    .customer-add-button {
        grid-column: 2;
        grid-row: 1;
        height: 42px;
        white-space: nowrap;
    }

    /* Aksi tabel rata kiri */
    .customer-action-group {
        justify-content: flex-start !important;
        width: max-content;
        margin-left: 0;
        margin-right: auto;
    }

    .management-table td:last-child,
    .management-table th:last-child {
        text-align: left !important;
    }

    @media(max-width: 900px) {
        .customer-toolbar {
            grid-template-columns: minmax(0, 1fr);
        }

        .customer-toolbar-form {
            grid-template-columns: minmax(0, 1fr) 150px auto;
        }

        .customer-add-button {
            grid-column: 1;
            grid-row: auto;
            justify-self: start;
        }
    }

    @media(max-width: 560px) {
        .customer-toolbar-form {
            grid-template-columns: minmax(0, 1fr) minmax(120px, 150px);
        }

        .customer-search {
            grid-column: 1 / -1;
        }

        .customer-toolbar .management-secondary {
            grid-column: 1 / -1;
            justify-self: start;
        }

        .customer-add-button {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-5">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#1d3557]">
                Manajemen Pelanggan
            </h1>
            <p class="mt-1 text-xs text-slate-500">
                Kelola akun, stamp, dan saldo reward pelanggan Laundry Station.
            </p>
        </div>
    </div>
    {{-- NOTIFIKASI ERROR --}}
    @if($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
        <strong>Data belum berhasil disimpan.</strong>
        <ul class="mt-1 list-inside list-disc">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- STATISTIK --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

        <div class="management-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Total Pelanggan</span>
                <span class="icon"><i class="fa-solid fa-users"></i></span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($totalCustomers) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">Seluruh akun pelanggan</p>
        </div>

        <div class="management-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Akun Aktif</span>
                <span class="icon" style="background:#dcfce7;color:#16a34a">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-green-700">
                {{ number_format($activeCustomers) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">
                {{ $totalCustomers - $activeCustomers }} akun nonaktif
            </p>
        </div>

        <div class="management-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Saldo Cuci Gratis</span>
                <span class="icon"><i class="fa-solid fa-ticket"></i></span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($freeWashTotal) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">
                Total kuota reward pelanggan
            </p>
        </div>

        <div class="management-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Siap Tukar Stamp</span>
                <span class="icon"><i class="fa-solid fa-tags"></i></span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($readyToRedeem) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">
                Memiliki minimal {{ $stampTarget }} stamp
            </p>
        </div>
    </div>

    {{-- TABEL PELANGGAN --}}
    <section class="management-card overflow-hidden">

        {{-- TOOLBAR --}}
        <div class="customer-toolbar">

            <form method="GET"
                action="{{ route('owner.customers.index') }}"
                class="customer-toolbar-form">

                <div class="relative customer-search">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, username, atau HP..."
                        class="management-input pl-9">
                </div>

                <select name="status" class="management-input customer-filter">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status')==='active' )>
                        Aktif
                    </option>
                    <option value="inactive" @selected(request('status')==='inactive' )>
                        Nonaktif
                    </option>
                </select>

                <button type="submit" class="management-secondary">
                    Cari
                </button>

                @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('owner.customers.index') }}"
                    class="text-xs text-slate-500 hover:text-blue-700">
                    Reset
                </a>
                @endif
            </form>

            <button type="button"
                onclick="openCustomerModal('create')"
                class="management-button customer-add-button">
                <i class="fa-solid fa-user-plus"></i>
                Tambah Pelanggan
            </button>
        </div>

        {{-- DATA --}}
        <div class="table-wrapper">
            <table class="management-table w-full">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Email & No. HP</th>
                        <th>Stamp</th>
                        <th>Saldo Cuci Gratis</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($customers as $customer)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-[#315b99]">
                                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-[#1d3557]">
                                        {{ $customer->name }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ '@' . $customer->username }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div>{{ $customer->email ?: '—' }}</div>
                            <div class="mt-1 text-[10px] text-slate-400">
                                {{ $customer->phone ?: '—' }}
                            </div>
                        </td>

                        <td>
                            <span class="management-badge badge-stamp">
                                {{ $customer->stamps }} Stamp
                            </span>
                        </td>

                        <td>
                            @if($customer->free_wash_balance > 0)
                            <span class="management-badge badge-reward">
                                {{ $customer->free_wash_balance }}x Gratis
                            </span>
                            @else
                            <span class="text-slate-400">0x</span>
                            @endif
                        </td>

                        <td>
                            <span class="management-badge {{ $customer->is_active ? 'badge-active' : 'badge-inactive' }}">
                                {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>

                        <td>
                            <div class="customer-action-group">

                                <button type="button"
                                    class="customer-action-btn"
                                    data-detail="{{ base64_encode(json_encode([
                                            'name' => $customer->name,
                                            'username' => $customer->username,
                                            'email' => $customer->email,
                                            'phone' => $customer->phone,
                                            'stamps' => $customer->stamps,
                                            'free_wash_balance' => $customer->free_wash_balance,
                                            'created_at' => $customer->created_at?->format('d M Y'),
                                            'transactions' => $customer->transactions->map(fn($t) => [
                                                'code' => $t->transaction_code,
                                                'service' => $t->service?->name ?? 'Laundry',
                                                'total' => number_format((float)$t->total_amount, 0, ',', '.'),
                                                'date' => $t->created_at?->format('d M Y'),
                                                'status' => $t->status
                                            ])->values()
                                        ])) }}"
                                    onclick="showCustomerDetail(this)">
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <button type="button"
                                    class="customer-action-btn"
                                    data-id="{{ $customer->id }}"
                                    data-name="{{ $customer->name }}"
                                    data-username="{{ $customer->username }}"
                                    data-email="{{ $customer->email }}"
                                    data-phone="{{ $customer->phone }}"
                                    onclick="openCustomerModal('edit', this)">
                                    Edit
                                </button>

                                <form method="POST"
                                    action="{{ route('owner.customers.status', $customer->id) }}"
                                    onsubmit="return confirm('Yakin ingin {{ $customer->is_active ? 'menonaktifkan' : 'mengaktifkan' }} pelanggan ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active"
                                        value="{{ $customer->is_active ? 0 : 1 }}">
                                    <button type="submit"
                                        class="customer-action-btn {{ $customer->is_active ? 'danger' : 'text-green-700' }}"
                                        title="{{ $customer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="fa-solid {{ $customer->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-users mb-2 text-2xl"></i>
                            <p>Belum ada data pelanggan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4">
            <p class="text-[11px] text-slate-500">
                Menampilkan {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }}
                dari {{ $customers->total() }} pelanggan
            </p>
            <div class="text-xs">
                {{ $customers->links() }}
            </div>
        </div>
    </section>
</div>


{{-- ======================================
     MODAL TAMBAH / EDIT PELANGGAN
====================================== --}}
<div class="management-modal" id="customerFormModal">
    <div class="management-modal-content">

        <div class="mb-5 flex items-center justify-between">
            <div>
                <h2 id="customerModalTitle" class="text-lg font-bold text-[#1d3557]">
                    Tambah Pelanggan
                </h2>
                <p class="mt-1 text-xs text-slate-400">
                    Lengkapi informasi akun pelanggan.
                </p>
            </div>
            <button type="button" onclick="closeCustomerModal()"
                class="text-xl text-slate-400">&times;</button>
        </div>

        <form id="customerForm" method="POST"
            action="{{ route('owner.customers.store') }}">
            @csrf
            <input type="hidden" name="_method" id="customerMethod" value="POST">

            <div class="space-y-3">

                <div>
                    <label class="management-label">Nama Lengkap *</label>
                    <input type="text" name="name" id="customerName"
                        class="management-input" required maxlength="100">
                </div>

                <div>
                    <label class="management-label">Username *</label>
                    <input type="text" name="username" id="customerUsername"
                        class="management-input" required maxlength="50">
                </div>

                <div>
                    <label class="management-label">Email</label>
                    <input type="email" name="email" id="customerEmail"
                        class="management-input">
                </div>

                <div>
                    <label class="management-label">Nomor HP</label>
                    <input type="text" name="phone" id="customerPhone"
                        class="management-input" maxlength="20">
                </div>

                <div>
                    <label class="management-label">
                        Password <span id="passwordRequired">*</span>
                    </label>
                    <input type="password" name="password" id="customerPassword"
                        class="management-input" minlength="8">
                    <p id="passwordHelp" class="mt-1 text-[10px] text-slate-400">
                        Minimal 8 karakter.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="closeCustomerModal()"
                    class="management-secondary">Batal</button>
                <button type="submit" class="management-button">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>


{{-- ======================================
     MODAL DETAIL PELANGGAN
====================================== --}}
<div class="management-modal" id="customerDetailModal">
    <div class="management-modal-content">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-bold text-[#1d3557]">Detail Pelanggan</h2>
            <button type="button" onclick="closeCustomerDetail()"
                class="text-xl text-slate-400">&times;</button>
        </div>

        <div class="rounded-xl bg-blue-50 p-4">
            <div id="detailName" class="font-bold text-[#1d3557]"></div>
            <div id="detailUsername" class="mt-1 text-xs text-slate-500"></div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl border p-3">
                <p class="text-[10px] text-slate-400">Saldo Stamp</p>
                <strong id="detailStamps" class="text-xl text-[#315b99]"></strong>
            </div>
            <div class="rounded-xl border p-3">
                <p class="text-[10px] text-slate-400">Cuci Gratis</p>
                <strong id="detailFreeWash" class="text-xl text-green-700"></strong>
            </div>
        </div>

        <div class="mt-4 space-y-2 text-xs">
            <p><strong>Email:</strong> <span id="detailEmail"></span></p>
            <p><strong>No. HP:</strong> <span id="detailPhone"></span></p>
            <p><strong>Bergabung:</strong> <span id="detailCreated"></span></p>
        </div>

        <div class="mt-5">
            <h3 class="mb-3 text-sm font-semibold">5 Transaksi Terakhir</h3>
            <div id="detailTransactions" class="space-y-2"></div>
        </div>

        <div class="mt-5 flex justify-end">
            <button type="button" onclick="closeCustomerDetail()"
                class="management-secondary">Tutup</button>
        </div>
    </div>
</div>
@endsection


@push('scripts')
<script>
    function openCustomerModal(mode, button = null) {
        const modal = document.getElementById('customerFormModal');
        const form = document.getElementById('customerForm');
        const method = document.getElementById('customerMethod');
        const password = document.getElementById('customerPassword');

        form.reset();

        if (mode === 'create') {
            document.getElementById('customerModalTitle').textContent = 'Tambah Pelanggan';
            form.action = "{{ route('owner.customers.store') }}";
            method.value = 'POST';
            password.required = true;
            document.getElementById('passwordRequired').style.display = 'inline';
            document.getElementById('passwordHelp').textContent = 'Minimal 8 karakter.';
        } else {
            document.getElementById('customerModalTitle').textContent = 'Edit Pelanggan';
            form.action = "{{ url('/owner/pelanggan') }}/" + button.dataset.id;
            method.value = 'PUT';
            password.required = false;
            document.getElementById('passwordRequired').style.display = 'none';
            document.getElementById('passwordHelp').textContent =
                'Kosongkan jika tidak ingin mengubah password.';

            document.getElementById('customerName').value = button.dataset.name;
            document.getElementById('customerUsername').value = button.dataset.username;
            document.getElementById('customerEmail').value = button.dataset.email || '';
            document.getElementById('customerPhone').value = button.dataset.phone || '';
        }

        modal.classList.add('show');
    }

    function closeCustomerModal() {
        document.getElementById('customerFormModal').classList.remove('show');
    }

    function closeCustomerDetail() {
        document.getElementById('customerDetailModal').classList.remove('show');
    }

    function showCustomerDetail(button) {
        const data = JSON.parse(
            decodeURIComponent(escape(atob(button.dataset.detail)))
        );

        document.getElementById('detailName').textContent = data.name;
        document.getElementById('detailUsername').textContent = '@' + data.username;
        document.getElementById('detailStamps').textContent = data.stamps + ' Stamp';
        document.getElementById('detailFreeWash').textContent =
            data.free_wash_balance + 'x';
        document.getElementById('detailEmail').textContent = data.email || 'Belum diisi';
        document.getElementById('detailPhone').textContent = data.phone || 'Belum diisi';
        document.getElementById('detailCreated').textContent = data.created_at || '-';

        const container = document.getElementById('detailTransactions');
        container.replaceChildren();

        if (!data.transactions.length) {
            const empty = document.createElement('p');
            empty.className = 'rounded-lg bg-slate-50 p-3 text-xs text-slate-400';
            empty.textContent = 'Belum ada transaksi.';
            container.appendChild(empty);
        } else {
            data.transactions.forEach(transaction => {
                const item = document.createElement('div');
                item.className = 'rounded-lg border border-slate-100 p-3';

                const title = document.createElement('strong');
                title.className = 'block text-xs text-[#315b99]';
                title.textContent = transaction.code;

                const service = document.createElement('p');
                service.className = 'mt-1 text-xs text-slate-600';
                service.textContent = transaction.service;

                const detail = document.createElement('p');
                detail.className = 'mt-1 text-[10px] text-slate-400';
                detail.textContent =
                    transaction.date + ' · Rp' + transaction.total +
                    ' · ' + transaction.status;

                item.append(title, service, detail);
                container.appendChild(item);
            });
        }

        document.getElementById('customerDetailModal').classList.add('show');
    }

    document.querySelectorAll('.management-modal').forEach(modal => {
        modal.addEventListener('click', event => {
            if (event.target === modal) modal.classList.remove('show');
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.management-modal')
                .forEach(modal => modal.classList.remove('show'));
        }
    });

    // Mencegah form tambah/edit pelanggan terkirim lebih dari satu kali.
    const customerForm = document.getElementById('customerForm');
    if (customerForm) {
        customerForm.addEventListener('submit', function(event) {
            if (this.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            this.dataset.submitting = 'true';

            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Menyimpan...';
            }
        });
    }
</script>
@endpush