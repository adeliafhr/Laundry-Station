<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserInvitation;
use App\Models\SystemSetting;
use App\Notifications\EmployeeInvitationNotification;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserManagementController extends Controller
{
    // ==========================================
    // MANAJEMEN PELANGGAN
    // ==========================================

    public function customers(Request $request)
    {
        $query = User::where('role', 'customer')
            ->with(['transactions' => function ($q) {
                $q->with('service')->latest()->take(5);
            }]);

        // PENCARIAN
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // FILTER STATUS
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $customers = $query->latest()
            ->paginate(5)
            ->withQueryString();

        $stampTarget = max((int) (
            SystemSetting::where('key', 'stamp_reward_threshold')
            ->value('value') ?? 10
        ), 1);

        $totalCustomers = User::where('role', 'customer')->count();

        $activeCustomers = User::where('role', 'customer')
            ->where('is_active', true)
            ->count();

        $freeWashTotal = User::where('role', 'customer')
            ->sum('free_wash_balance');

        $readyToRedeem = User::where('role', 'customer')
            ->where('stamps', '>=', $stampTarget)
            ->count();

        return view('owner.customers.index', compact(
            'customers',
            'stampTarget',
            'totalCustomers',
            'activeCustomers',
            'freeWashTotal',
            'readyToRedeem'
        ));
    }

    // TAMBAH PELANGGAN
    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username'
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email'
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,

            // Password disimpan dalam bentuk hash.
            'password' => Hash::make($validated['password']),
        ]);

        $user->role = 'customer';
        $user->is_active = true;
        $user->save();

        app(ActivityLogService::class)->record(
            'customer.created',
            'Owner menambahkan pelanggan ' . $user->name . '.',
            $user,
            ['username' => $user->username]
        );

        return back()->with(
            'success',
            'Pelanggan berhasil ditambahkan.'
        );
    }

    // EDIT PELANGGAN
    public function updateCustomer(Request $request, User $user)
    {
        abort_unless($user->role === 'customer', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id)
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id)
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with(
            'success',
            'Data pelanggan berhasil diperbarui.'
        );
    }

    // STATUS PELANGGAN
    public function customerStatus(Request $request, User $user)
    {
        abort_unless($user->role === 'customer', 404);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->is_active = $validated['is_active'];
        $user->save();

        return back()->with(
            'success',
            'Status pelanggan berhasil diperbarui.'
        );
    }

    // ==========================================
    // MANAJEMEN KARYAWAN
    // ==========================================

    public function employees(Request $request)
    {
        $query = User::whereIn('role', ['owner', 'cashier']);

        // PENCARIAN
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // FILTER ROLE
        if (in_array($request->role, ['owner', 'cashier'])) {
            $query->where('role', $request->role);
        }

        // FILTER STATUS
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $employees = $query->orderByRaw(
            "CASE WHEN role = 'owner' THEN 0 ELSE 1 END"
        )
            ->orderBy('name')
            ->paginate(5)
            ->withQueryString();

        $totalEmployees = User::whereIn('role', ['owner', 'cashier'])->count();

        $ownerCount = User::where('role', 'owner')->count();

        $cashierCount = User::where('role', 'cashier')->count();

        $activeEmployees = User::whereIn('role', ['owner', 'cashier'])
            ->where('is_active', true)
            ->count();

        return view('owner.employees.index', compact(
            'employees',
            'totalEmployees',
            'ownerCount',
            'cashierCount',
            'activeEmployees'
        ));
    }

    // TAMBAH KARYAWAN (UNDANGAN EMAIL -> PEGAWAI BUAT PASSWORD & VERIFIKASI EMAIL)
    public function storeEmployee(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username'
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'
            ],

            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'email.required' => 'Email wajib diisi untuk mengirim undangan aktivasi pegawai.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));

        if (User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email sudah digunakan oleh akun lain.',
            ]);
        }

        [$employee, $plainToken] = DB::transaction(function () use ($request, $validated, $normalizedEmail) {
            $employee = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $normalizedEmail,
                'phone' => $validated['phone'] ?? null,

                // Password acak sementara sampai pegawai membuat password melalui link undangan.
                'password' => Hash::make(Str::random(40)),
            ]);

            // Menu ini hanya boleh membuat akun Kasir.
            $employee->forceFill([
                'role' => 'cashier',
                'is_active' => true,
                'email_verified_at' => null,
                'requires_email_verification' => true,
                'created_by' => $request->user()->id,
                'invitation_accepted_at' => null,
            ])->save();

            $plainToken = Str::random(64);

            UserInvitation::create([
                'user_id' => $employee->id,
                'email' => $normalizedEmail,
                'token' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(72),
                'created_by' => $request->user()->id,
            ]);

            return [$employee, $plainToken];
        });

        app(ActivityLogService::class)->record(
            'employee.invited',
            'Owner membuat akun pegawai ' . $employee->name . ' dan mengirim email undangan.',
            $employee,
            ['username' => $employee->username, 'email' => $employee->email]
        );

        try {
            $employee->notify(new EmployeeInvitationNotification($plainToken, $request->user()->name));
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email undangan pegawai.', [
                'user_id' => $employee->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Akun pegawai berhasil dibuat, namun email undangan gagal terkirim. Silakan gunakan tombol Kirim Ulang Undangan setelah konfigurasi email siap.'
            );
        }

        return back()->with(
            'success',
            'Pegawai berhasil ditambahkan dan email undangan telah dikirim ke ' . $employee->email . '.'
        );
    }

    // KIRIM ULANG UNDANGAN PEGAWAI
    public function resendEmployeeInvitation(Request $request, User $user)
    {
        abort_unless($user->role === 'cashier', 404);

        if (!$user->is_active) {
            return back()->with('error', 'Akun pegawai nonaktif tidak dapat menerima undangan.');
        }

        if (!$user->hasPendingInvitation()) {
            return back()->with('success', 'Pegawai ini sudah menyelesaikan aktivasi akun.');
        }

        if (empty($user->email)) {
            return back()->with('error', 'Pegawai belum memiliki alamat email. Silakan lengkapi email terlebih dahulu.');
        }

        $plainToken = DB::transaction(function () use ($request, $user) {
            UserInvitation::query()
                ->where('user_id', $user->id)
                ->whereNull('accepted_at')
                ->update(['expires_at' => now()]);

            $plainToken = Str::random(64);

            UserInvitation::create([
                'user_id' => $user->id,
                'email' => strtolower(trim($user->email)),
                'token' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(72),
                'created_by' => $request->user()->id,
            ]);

            return $plainToken;
        });

        try {
            $user->notify(new EmployeeInvitationNotification($plainToken, $request->user()->name));
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim ulang email undangan pegawai.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with('error', 'Gagal mengirim ulang email undangan. Periksa konfigurasi email.');
        }

        return back()->with(
            'success',
            'Email undangan aktivasi berhasil dikirim ulang ke ' . $user->email . '.'
        );
    }

    // TAMBAH OWNER TAMBAHAN (WAJIB VERIFIKASI EMAIL)
    public function storeOwner(Request $request)
    {
        $actor = $request->user();

        abort_unless(
            $actor && $actor->canCreateAdditionalOwner(),
            403,
            'Hanya Owner yang berwenang yang dapat menambahkan akun Owner tambahan.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username'
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email aktif wajib diisi untuk verifikasi akun Owner tambahan.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));

        if (User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email sudah digunakan oleh akun lain.',
            ]);
        }

        $owner = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $normalizedEmail,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        $owner->forceFill([
            'role' => 'owner',
            'is_primary_owner' => false,
            'is_active' => true,
            'email_verified_at' => null,
            'requires_email_verification' => true,
            'created_by' => $actor->id,
        ])->save();

        app(ActivityLogService::class)->record(
            'owner.created',
            'Owner ' . $actor->name . ' menambahkan Owner tambahan ' . $owner->name . '.',
            $owner,
            ['username' => $owner->username, 'email' => $owner->email]
        );

        try {
            $owner->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi owner tambahan.', [
                'user_id' => $owner->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Akun Owner tambahan berhasil dibuat, namun email verifikasi gagal terkirim. Gunakan tombol Kirim Ulang Verifikasi.'
            );
        }

        return back()->with(
            'success',
            'Owner tambahan berhasil dibuat. Link verifikasi email wajib telah dikirim ke ' . $owner->email . '.'
        );
    }

    // KIRIM ULANG VERIFIKASI OWNER TAMBAHAN
    public function resendOwnerVerification(Request $request, User $user)
    {
        $actor = $request->user();

        abort_unless($actor && $actor->canCreateAdditionalOwner(), 403);
        abort_unless($user->role === 'owner', 404);

        if ($user->hasVerifiedEmail()) {
            return back()->with('success', 'Email akun Owner tersebut sudah terverifikasi.');
        }

        if ($user->hasLocalOrMissingEmail()) {
            return back()->with('error', 'Akun Owner ini masih menggunakan email lokal atau belum memiliki email aktif.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim ulang email verifikasi owner.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with('error', 'Gagal mengirim ulang email verifikasi. Periksa konfigurasi email.');
        }

        return back()->with(
            'success',
            'Link verifikasi email berhasil dikirim ulang ke ' . $user->email . '.'
        );
    }

    // EDIT KARYAWAN
    public function updateEmployee(Request $request, User $user)
    {
        abort_unless($user->role === 'cashier', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id)
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id)
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $newEmail = !empty($validated['email'])
            ? strtolower(trim($validated['email']))
            : null;
        $emailChanged = strtolower(trim((string) $user->email)) !== (string) ($newEmail ?? '');

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $newEmail,
            'phone' => $validated['phone'] ?? null,
        ]);

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged && $user->hasPendingInvitation() && !empty($user->email)) {
            $plainToken = DB::transaction(function () use ($request, $user) {
                UserInvitation::query()
                    ->where('user_id', $user->id)
                    ->whereNull('accepted_at')
                    ->update(['expires_at' => now()]);

                $plainToken = Str::random(64);

                UserInvitation::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'token' => hash('sha256', $plainToken),
                    'expires_at' => now()->addHours(72),
                    'created_by' => $request->user()->id,
                ]);

                return $plainToken;
            });

            try {
                $user->notify(new EmployeeInvitationNotification($plainToken, $request->user()->name));
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim undangan setelah perubahan email pegawai.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return back()->with(
            'success',
            'Data karyawan berhasil diperbarui.'
        );
    }

    // STATUS KARYAWAN
    public function employeeStatus(Request $request, User $user)
    {
        abort_unless($user->role === 'cashier', 404);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->is_active = $validated['is_active'];
        $user->save();

        return back()->with(
            'success',
            'Status karyawan berhasil diperbarui.'
        );
    }
}
