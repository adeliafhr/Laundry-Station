<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    // ==========================================
    // LOGIN
    // ==========================================

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Hanya akun aktif yang boleh login.
        $credentials['is_active'] = true;

        if (!Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah, atau akun tidak aktif.',
            ]);
        }

        $user = Auth::user();

        // Akun baru yang wajib verifikasi (Customer baru, Pegawai baru, Owner tambahan)
        // tidak dapat login sebelum verifikasi email selesai.
        // Akun lama dan Owner pertama tetap dapat login seperti biasa.
        if ($user && $user->needsEmailVerification()) {
            $pendingEmail = $user->email;
            $hasPendingInvitation = $user->hasPendingInvitation();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($hasPendingInvitation) {
                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->withErrors([
                        'username' => 'Akun pegawai Anda belum diaktivasi. Silakan buka email undangan untuk membuat password dan memverifikasi email terlebih dahulu.',
                    ]);
            }

            return back()
                ->withInput($request->only('username', 'remember'))
                ->with('pending_verification_email', $pendingEmail)
                ->withErrors([
                    'username' => 'Email akun Anda belum diverifikasi. Silakan cek email dan klik link verifikasi sebelum login.',
                ]);
        }

        $request->session()->regenerate();

        return $this->redirectByRole();
    }

    // ==========================================
    // REGISTER
    // ==========================================

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username',
            ],

            'email' => [
                'required',
                'email',
                'max:100',
                'unique:users,email',
            ],

            'phone' => ['required', 'string', 'max:20'],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',

            'username.unique' => 'Username sudah digunakan.',

            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung.',

            'email.required' => 'Email wajib diisi.',

            'email.unique' => 'Email sudah terdaftar.',

            'phone.required' => 'Nomor HP wajib diisi.',

            'password.min' => 'Password minimal 8 karakter.',

            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));

        if (User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email sudah terdaftar.',
            ]);
        }

        // Membuat akun pelanggan baru dengan kewajiban verifikasi email sebelum login.
        // Role dan saldo tidak diambil dari input pengguna.
        $user = User::forceCreate([
            'name' => $validated['name'],

            'username' => $validated['username'],

            'email' => $normalizedEmail,

            'email_verified_at' => null,

            'requires_email_verification' => true,

            'phone' => $validated['phone'],

            // Password disimpan dalam bentuk hash.
            'password' => Hash::make($validated['password']),

            'role' => 'customer',

            'stamps' => 0,

            'free_wash_balance' => 0,

            'is_active' => true,
        ]);

        try {
            $user->sendEmailVerificationNotification();

            return redirect()
                ->route('verification.notice')
                ->with('pending_verification_email', $user->email)
                ->with(
                    'success',
                    'Registrasi berhasil! Link verifikasi telah dikirim ke ' . $user->email . '. Silakan verifikasi email sebelum login.'
                );
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi registrasi customer.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('verification.notice')
                ->with('pending_verification_email', $user->email)
                ->with(
                    'error',
                    'Akun berhasil dibuat, namun email verifikasi gagal terkirim. Silakan gunakan tombol kirim ulang verifikasi setelah konfigurasi email aktif.'
                );
        }
    }

    // ==========================================
    // REDIRECT BERDASARKAN ROLE
    // ==========================================

    private function redirectByRole()
    {
        $role = Auth::user()->role;

        return match ($role) {
            'owner' => redirect()->route('owner.dashboard'),

            'cashier' => redirect()->route('cashier.dashboard'),

            'customer' => redirect()->route('customer.dashboard'),

            default => $this->logoutUnauthorized(),
        };
    }

    private function logoutUnauthorized()
    {
        Auth::logout();

        request()->session()->invalidate();

        request()->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors([
                'username' => 'Role akun tidak dikenali.',
            ]);
    }

    // ==========================================
    // LOGOUT
    // ==========================================

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Berhasil logout.');
    }
}
