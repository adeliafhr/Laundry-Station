@extends('owner.layout.app')

@section('title', 'Manajemen Karyawan')

@push('styles')
<style>
    .employee-stat {
        background: white;
        border: 1px solid #e1e9f3;
        border-radius: 13px;
        padding: 16px;
    }

    .employee-icon {
        width: 36px;
        height: 36px;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: #edf4ff;
        color: #315b99;
    }

    .employee-card {
        background: white;
        border: 1px solid #e1e9f3;
        border-radius: 14px;
        overflow: hidden;
    }

    .employee-table th {
        background: #f7f9fc;
        color: #526780;
        font-weight: 600;
        white-space: nowrap;
    }

    .employee-table th,
    .employee-table td {
        padding: 12px;
        border-bottom: 1px solid #edf0f5;
        text-align: left;
        font-size: 12px;
    }

    .employee-table tr:last-child td {
        border-bottom: 0;
    }

    .employee-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .employee-active {
        background: #dcfce7;
        color: #087c47;
    }

    .employee-inactive {
        background: #fee2e2;
        color: #b42318;
    }

    .employee-owner {
        background: #315b99;
        color: white;
    }

    .employee-cashier {
        background: #eaf1fc;
        color: #315b99;
    }

    .employee-modal {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, .48);
    }

    .employee-modal.show {
        display: flex;
    }

    .employee-modal-content {
        width: 100%;
        max-width: 470px;
        max-height: 90vh;
        overflow-y: auto;
        border-radius: 16px;
        background: white;
        padding: 22px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .16);
    }

    .employee-input {
        width: 100%;
        border: 1px solid #dce5f0;
        border-radius: 9px;
        padding: 10px 12px;
        font-size: 12px;
        outline: none;
    }

    .employee-input:focus {
        border-color: #315b99;
    }

    .employee-label {
        display: block;
        margin-bottom: 6px;
        font-size: 11px;
        font-weight: 600;
        color: #344861;
    }

    .employee-button {
        background: #315b99;
        color: white;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 11px;
        font-weight: 600;
    }

    .employee-secondary {
        border: 1px solid #dce5f0;
        border-radius: 8px;
        padding: 9px 13px;
        font-size: 11px;
    }

    @media(max-width:700px) {
        .employee-table-wrapper {
            overflow-x: auto;
        }

        .employee-table {
            min-width: 750px;
        }
    }


    /* =====================================
   TOOLBAR MANAJEMEN KARYAWAN
===================================== */

    .employee-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 16px;
        box-sizing: border-box;
        border-bottom: 1px solid #edf0f5;
    }

    .employee-toolbar-form {
        display: grid;
        grid-template-columns: minmax(180px, 1fr) 140px 140px auto;
        align-items: center;
        gap: 10px;
        width: 100%;
        min-width: 0;
    }

    .employee-search {
        width: 100%;
        min-width: 0;
    }

    .employee-search .employee-input {
        padding-left: 36px;
    }

    .employee-filter {
        width: 140px !important;
        min-width: 0;
    }

    .employee-toolbar .employee-input,
    .employee-toolbar .employee-secondary,
    .employee-add-button {
        height: 42px;
        box-sizing: border-box;
    }

    .employee-toolbar .employee-input {
        width: 100%;
        min-width: 0;
    }

    .employee-toolbar .employee-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 15px;
        white-space: nowrap;
    }

    .employee-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 16px;
        white-space: nowrap;
    }

    /* AKSI TABEL RATA KIRI */

    .employee-action-group {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 6px;
        width: max-content;
    }

    .employee-table th:last-child,
    .employee-table td:last-child {
        text-align: left !important;
    }

    /* RESPONSIVE */

    @media (max-width: 1100px) {
        .employee-toolbar {
            grid-template-columns: 1fr;
        }

        .employee-toolbar-form {
            grid-template-columns: minmax(0, 1fr) 130px 130px auto;
        }

        .employee-add-button {
            justify-self: start;
        }
    }

    @media (max-width: 700px) {
        .employee-toolbar-form {
            grid-template-columns: 1fr 1fr;
        }

        .employee-search {
            grid-column: 1 / -1;
        }

        .employee-toolbar .employee-secondary {
            justify-self: start;
        }

        .employee-add-button {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-5">

    {{-- HEADER --}}
    <div>
        <h1 class="text-2xl font-bold text-[#1d3557]">
            Manajemen Karyawan
        </h1>
        <p class="mt-1 text-xs text-slate-500">
            Kelola akun Owner dan Kasir Laundry Station.
        </p>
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

        <div class="employee-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Total Karyawan</span>
                <span class="employee-icon">
                    <i class="fa-solid fa-users"></i>
                </span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($totalEmployees) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">
                Akun staff terdaftar
            </p>
        </div>

        <div class="employee-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Owner / Admin</span>
                <span class="employee-icon">
                    <i class="fa-solid fa-user-shield"></i>
                </span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($ownerCount) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">Role Owner</p>
        </div>

        <div class="employee-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Kasir</span>
                <span class="employee-icon">
                    <i class="fa-solid fa-cash-register"></i>
                </span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-[#1d3557]">
                {{ number_format($cashierCount) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">Role cashier</p>
        </div>

        <div class="employee-stat">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500">Akun Aktif</span>
                <span class="employee-icon" style="background:#dcfce7;color:#16a34a">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <h2 class="mt-3 text-2xl font-bold text-green-700">
                {{ number_format($activeEmployees) }}
            </h2>
            <p class="mt-1 text-[10px] text-slate-400">
                {{ $totalEmployees - $activeEmployees }} akun nonaktif
            </p>
        </div>
    </div>

    {{-- TABEL KARYAWAN --}}
    <section class="employee-card">

        {{-- TOOLBAR --}}
        <div class="employee-toolbar">

            <form method="GET"
                action="{{ route('owner.employees.index') }}"
                class="employee-toolbar-form">

                <div class="relative employee-search">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, username, atau HP..."
                        class="employee-input pl-9">
                </div>

                <select name="role" class="employee-input employee-filter">
                    <option value="">Semua Role</option>
                    <option value="owner" @selected(request('role')==='owner' )>
                        Owner
                    </option>
                    <option value="cashier" @selected(request('role')==='cashier' )>
                        Kasir
                    </option>
                </select>

                <select name="status" class="employee-input employee-filter">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status')==='active' )>
                        Aktif
                    </option>
                    <option value="inactive" @selected(request('status')==='inactive' )>
                        Nonaktif
                    </option>
                </select>

                <button type="submit" class="employee-secondary">
                    Cari
                </button>

                @if(request()->hasAny(['search', 'role', 'status']))
                <a href="{{ route('owner.employees.index') }}"
                    class="text-xs text-slate-500 hover:text-blue-700">
                    Reset
                </a>
                @endif
            </form>

            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                @if(auth()->user()?->canCreateAdditionalOwner())
                <button type="button"
                    onclick="openOwnerModal()"
                    class="employee-secondary employee-add-button"
                    style="background:#fff;color:#315b99;border-color:#315b99;">
                    <i class="fa-solid fa-user-shield"></i>
                    Tambah Owner
                </button>
                @endif

                <button type="button"
                    onclick="openEmployeeModal('create')"
                    class="employee-button employee-add-button">
                    <i class="fa-solid fa-user-plus"></i>
                    Tambah Karyawan
                </button>
            </div>
        </div>

        {{-- DATA --}}
        <div class="employee-table-wrapper">
            <table class="employee-table w-full">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Role</th>
                        <th>Email & No. HP</th>
                        <th>Terdaftar</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($employees as $employee)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-[#315b99]">
                                    {{ strtoupper(substr($employee->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-[#1d3557]">
                                        {{ $employee->name }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ '@' . $employee->username }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            @if($employee->role === 'owner')
                            <span class="employee-badge employee-owner">
                                Owner
                            </span>
                            @else
                            <span class="employee-badge employee-cashier">
                                Kasir
                            </span>
                            @endif
                        </td>

                        <td>
                            <div>{{ $employee->email ?: '—' }}</div>
                            <div class="mt-1 text-[10px] text-slate-400">
                                {{ $employee->phone ?: '—' }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap">
                            {{ $employee->created_at?->format('d M Y') }}
                        </td>

                        <td>
                            <span class="employee-badge {{ $employee->is_active ? 'employee-active' : 'employee-inactive' }}">
                                {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if($employee->hasPendingInvitation())
                            <div class="mt-1">
                                <span class="employee-badge" style="background:#fef3c7;color:#92400e;">
                                    Menunggu Aktivasi
                                </span>
                            </div>
                            @elseif($employee->needsEmailVerification())
                            <div class="mt-1">
                                <span class="employee-badge" style="background:#fef3c7;color:#92400e;">
                                    Wajib Verifikasi Email
                                </span>
                            </div>
                            @elseif($employee->hasVerifiedEmail())
                            <div class="mt-1 text-[10px] text-green-700 font-medium">
                                <i class="fa-solid fa-circle-check mr-1"></i> Email Terverifikasi
                            </div>
                            @elseif($employee->role === 'owner' && !$employee->hasVerifiedEmail())
                            <div class="mt-1 text-[10px] text-amber-700">
                                Email belum diverifikasi
                            </div>
                            @endif
                        </td>

                        <td>
                            <div class="employee-action-group">

                                <button type="button"
                                    class="employee-action-btn"
                                    title="Lihat detail"
                                    data-name="{{ $employee->name }}"
                                    data-username="{{ $employee->username }}"
                                    data-email="{{ $employee->email }}"
                                    data-phone="{{ $employee->phone }}"
                                    data-role="{{ $employee->role }}"
                                    data-created="{{ $employee->created_at?->format('d M Y') }}"
                                    data-active="{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}"
                                    onclick="showEmployeeDetail(this)">
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                @if($employee->role === 'cashier')
                                <button type="button"
                                    class="employee-action-btn"
                                    data-id="{{ $employee->id }}"
                                    data-name="{{ $employee->name }}"
                                    data-username="{{ $employee->username }}"
                                    data-email="{{ $employee->email }}"
                                    data-phone="{{ $employee->phone }}"
                                    onclick="openEmployeeModal('edit', this)">
                                    Edit
                                </button>

                                @if($employee->hasPendingInvitation() && $employee->is_active)
                                <form method="POST"
                                    action="{{ route('owner.employees.invitation.resend', $employee->id) }}">
                                    @csrf
                                    <button type="submit"
                                        class="employee-action-btn"
                                        style="color:#315b99;"
                                        title="Kirim ulang undangan aktivasi">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </button>
                                </form>
                                @endif

                                <form method="POST"
                                    action="{{ route('owner.employees.status', $employee->id) }}"
                                    onsubmit="return confirm('Yakin ingin {{ $employee->is_active ? 'menonaktifkan' : 'mengaktifkan' }} karyawan ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active"
                                        value="{{ $employee->is_active ? 0 : 1 }}">
                                    <button type="submit"
                                        class="employee-action-btn {{ $employee->is_active ? 'danger' : 'text-green-700' }}"
                                        title="{{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="fa-solid {{ $employee->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                    </button>
                                </form>
                                @else
                                    @if(!$employee->hasVerifiedEmail() && !$employee->hasLocalOrMissingEmail() && auth()->user()?->canCreateAdditionalOwner())
                                    <form method="POST"
                                        action="{{ route('owner.owners.verification.resend', $employee->id) }}">
                                        @csrf
                                        <button type="submit"
                                            class="employee-action-btn"
                                            style="color:#315b99;"
                                            title="Kirim ulang verifikasi email">
                                            <i class="fa-solid fa-paper-plane"></i>
                                        </button>
                                    </form>
                                    @else
                                    <span class="text-[10px] text-slate-400">
                                        Admin
                                    </span>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-users mb-2 text-2xl"></i>
                            <p>Belum ada data karyawan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4">
            <p class="text-[11px] text-slate-500">
                Menampilkan {{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }}
                dari {{ $employees->total() }} karyawan
            </p>
            <div class="text-xs">
                {{ $employees->links() }}
            </div>
        </div>
    </section>
</div>


{{-- ======================================
     MODAL TAMBAH / EDIT KARYAWAN
====================================== --}}
<div class="employee-modal" id="employeeFormModal">
    <div class="employee-modal-content">

        <div class="mb-5 flex items-center justify-between">
            <div>
                <h2 id="employeeModalTitle" class="text-lg font-bold text-[#1d3557]">
                    Tambah Karyawan
                </h2>
                <p class="mt-1 text-xs text-slate-400">
                    Buat akun untuk petugas Laundry Station.
                </p>
            </div>
            <button type="button" onclick="closeEmployeeModal()"
                class="text-xl text-slate-400">&times;</button>
        </div>

        <form id="employeeForm" method="POST"
            action="{{ route('owner.employees.store') }}">
            @csrf
            <input type="hidden" name="_method" id="employeeMethod" value="POST">

            <div class="mb-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800" id="employeeModalNotice">
                <i class="fa-solid fa-circle-info mr-1"></i>
                Akun yang dibuat otomatis memiliki role <strong>Kasir</strong>. Email undangan akan dikirim agar pegawai membuat password dan memverifikasi emailnya sebelum login.
            </div>

            <div class="space-y-3">
                <div>
                    <label class="employee-label">Nama Lengkap *</label>
                    <input type="text" name="name" id="employeeName"
                        class="employee-input" required maxlength="100">
                </div>

                <div>
                    <label class="employee-label">Username *</label>
                    <input type="text" name="username" id="employeeUsername"
                        class="employee-input" required maxlength="50">
                </div>

                <div>
                    <label class="employee-label">Email <span id="employeeEmailRequired">*</span></label>
                    <input type="email" name="email" id="employeeEmail"
                        class="employee-input" required>
                </div>

                <div>
                    <label class="employee-label">Nomor HP</label>
                    <input type="text" name="phone" id="employeePhone"
                        class="employee-input" maxlength="20">
                </div>

                <div id="employeePasswordGroup" style="display:none;">
                    <label class="employee-label">
                        Password <span id="employeePasswordRequired">*</span>
                    </label>
                    <input type="password" name="password" id="employeePassword"
                        class="employee-input" minlength="8">
                    <p id="employeePasswordHelp" class="mt-1 text-[10px] text-slate-400">
                        Kosongkan jika tidak ingin mengganti password.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="closeEmployeeModal()"
                    class="employee-secondary">Batal</button>
                <button type="submit" class="employee-button">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>


{{-- ======================================
     MODAL DETAIL KARYAWAN
====================================== --}}
<div class="employee-modal" id="employeeDetailModal">
    <div class="employee-modal-content">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-bold text-[#1d3557]">Detail Karyawan</h2>
            <button type="button" onclick="closeEmployeeDetail()"
                class="text-xl text-slate-400">&times;</button>
        </div>

        <div class="rounded-xl bg-blue-50 p-4">
            <div id="employeeDetailName" class="font-bold text-[#1d3557]"></div>
            <div id="employeeDetailUsername" class="mt-1 text-xs text-slate-500"></div>
        </div>

        <div class="mt-4 space-y-3 text-xs">
            <p><strong>Role:</strong> <span id="employeeDetailRole"></span></p>
            <p><strong>Email:</strong> <span id="employeeDetailEmail"></span></p>
            <p><strong>No. HP:</strong> <span id="employeeDetailPhone"></span></p>
            <p><strong>Terdaftar:</strong> <span id="employeeDetailCreated"></span></p>
            <p><strong>Status:</strong> <span id="employeeDetailStatus"></span></p>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="button" onclick="closeEmployeeDetail()"
                class="employee-secondary">Tutup</button>
        </div>
    </div>
</div>

{{-- ======================================
     MODAL TAMBAH OWNER TAMBAHAN
====================================== --}}
@if(auth()->user()?->canCreateAdditionalOwner())
<div class="employee-modal" id="ownerFormModal">
    <div class="employee-modal-content">
        <div class="mb-5 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-[#1d3557]">Tambah Owner Baru</h2>
                <p class="mt-1 text-xs text-slate-400">
                    Owner tambahan wajib memverifikasi email sebelum dapat login.
                </p>
            </div>
            <button type="button" onclick="closeOwnerModal()"
                class="text-xl text-slate-400">&times;</button>
        </div>

        <form id="ownerCreateForm" method="POST" action="{{ route('owner.owners.store') }}">
            @csrf

            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                <i class="fa-solid fa-shield-halved mr-1"></i>
                Akun ini akan memiliki role <strong>Owner</strong> dan menerima link verifikasi email wajib.
            </div>

            <div class="space-y-3">
                <div>
                    <label class="employee-label">Nama Lengkap *</label>
                    <input type="text" name="name" class="employee-input" required maxlength="100">
                </div>

                <div>
                    <label class="employee-label">Username *</label>
                    <input type="text" name="username" class="employee-input" required maxlength="50">
                </div>

                <div>
                    <label class="employee-label">Email Aktif *</label>
                    <input type="email" name="email" class="employee-input" required maxlength="255">
                </div>

                <div>
                    <label class="employee-label">Nomor HP</label>
                    <input type="text" name="phone" class="employee-input" maxlength="20">
                </div>

                <div>
                    <label class="employee-label">Password *</label>
                    <input type="password" name="password" class="employee-input" required minlength="8">
                </div>

                <div>
                    <label class="employee-label">Konfirmasi Password *</label>
                    <input type="password" name="password_confirmation" class="employee-input" required minlength="8">
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="closeOwnerModal()"
                    class="employee-secondary">Batal</button>
                <button type="submit" class="employee-button">
                    <i class="fa-solid fa-user-shield mr-1"></i> Buat Owner & Kirim Verifikasi
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection


@push('scripts')
<script>
    function openEmployeeModal(mode, button = null) {
        const modal = document.getElementById('employeeFormModal');
        const form = document.getElementById('employeeForm');
        const method = document.getElementById('employeeMethod');
        const email = document.getElementById('employeeEmail');
        const emailReq = document.getElementById('employeeEmailRequired');
        const passwordGroup = document.getElementById('employeePasswordGroup');
        const password = document.getElementById('employeePassword');
        const notice = document.getElementById('employeeModalNotice');

        form.reset();

        if (mode === 'create') {
            document.getElementById('employeeModalTitle').textContent = 'Tambah Karyawan';
            form.action = "{{ route('owner.employees.store') }}";
            method.value = 'POST';
            email.required = true;
            emailReq.style.display = 'inline';
            passwordGroup.style.display = 'none';
            password.required = false;
            password.disabled = true;
            notice.style.display = 'block';
        } else {
            document.getElementById('employeeModalTitle').textContent = 'Edit Karyawan';
            form.action = "{{ url('/owner/karyawan') }}/" + button.dataset.id;
            method.value = 'PUT';
            email.required = false;
            emailReq.style.display = 'none';
            passwordGroup.style.display = 'block';
            password.disabled = false;
            password.required = false;
            document.getElementById('employeePasswordRequired').style.display = 'none';
            document.getElementById('employeePasswordHelp').textContent =
                'Kosongkan jika tidak ingin mengganti password.';
            notice.style.display = 'none';

            document.getElementById('employeeName').value = button.dataset.name;
            document.getElementById('employeeUsername').value = button.dataset.username;
            document.getElementById('employeeEmail').value = button.dataset.email || '';
            document.getElementById('employeePhone').value = button.dataset.phone || '';
        }

        modal.classList.add('show');
    }

    function openOwnerModal() {
        const modal = document.getElementById('ownerFormModal');
        const form = document.getElementById('ownerCreateForm');
        if (form) form.reset();
        modal?.classList.add('show');
    }

    function closeOwnerModal() {
        document.getElementById('ownerFormModal')?.classList.remove('show');
    }

    function closeEmployeeModal() {
        document.getElementById('employeeFormModal').classList.remove('show');
    }

    function showEmployeeDetail(button) {
        document.getElementById('employeeDetailName').textContent = button.dataset.name;
        document.getElementById('employeeDetailUsername').textContent = '@' + button.dataset.username;
        document.getElementById('employeeDetailRole').textContent =
            button.dataset.role === 'owner' ? 'Owner / Admin' : 'Kasir';
        document.getElementById('employeeDetailEmail').textContent =
            button.dataset.email || 'Belum diisi';
        document.getElementById('employeeDetailPhone').textContent =
            button.dataset.phone || 'Belum diisi';
        document.getElementById('employeeDetailCreated').textContent =
            button.dataset.created || '-';
        document.getElementById('employeeDetailStatus').textContent =
            button.dataset.active;

        document.getElementById('employeeDetailModal').classList.add('show');
    }

    function closeEmployeeDetail() {
        document.getElementById('employeeDetailModal').classList.remove('show');
    }

    document.querySelectorAll('.employee-modal').forEach(modal => {
        modal.addEventListener('click', event => {
            if (event.target === modal) modal.classList.remove('show');
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.employee-modal')
                .forEach(modal => modal.classList.remove('show'));
        }
    });

    // Mencegah form tambah/edit karyawan terkirim lebih dari satu kali.
    const employeeForm = document.getElementById('employeeForm');
    if (employeeForm) {
        employeeForm.addEventListener('submit', function(event) {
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