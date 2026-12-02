<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        return view('owner.profile.index', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username sudah digunakan pengguna lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        $emailChanged = strtolower(trim((string) $user->email)) !== $normalizedEmail;

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'phone' => $validated['phone'] ?? null,
            'email' => $normalizedEmail,
        ]);

        if ($emailChanged) {
            // Owner pertama tetap dapat login tanpa pemaksaan blokir (requires_email_verification tidak dipaksa true).
            $user->email_verified_at = null;
        }

        $user->save();

        app(ActivityLogService::class)->record(
            'owner.profile_updated',
            'Owner ' . $user->name . ' memperbarui informasi akun' . ($emailChanged ? ' dan mengubah email.' : '.'),
            $user,
            ['email_changed' => $emailChanged]
        );

        if ($emailChanged && !$user->hasLocalOrMissingEmail()) {
            try {
                $user->sendEmailVerificationNotification();

                return redirect()
                    ->route('owner.profile.index')
                    ->with('success', 'Profil diperbarui dan link verifikasi telah dikirim ke ' . $user->email . '.');
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim verifikasi email owner.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);

                return redirect()
                    ->route('owner.profile.index')
                    ->with('error', 'Profil tersimpan, namun gagal mengirim email verifikasi. Periksa pengaturan email lalu kirim ulang verifikasi.');
            }
        }

        return redirect()
            ->route('owner.profile.index')
            ->with('success', 'Informasi akun Owner berhasil diperbarui.');
    }

    public function sendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()
                ->route('owner.profile.index')
                ->with('success', 'Email akun Owner Anda sudah terverifikasi.');
        }

        if ($user->hasLocalOrMissingEmail()) {
            return redirect()
                ->route('owner.profile.index')
                ->with('error', 'Harap perbarui alamat email dari email lokal (.local) ke alamat email aktif terlebih dahulu.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim ulang verifikasi email owner.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('owner.profile.index')
                ->with('error', 'Gagal mengirim email verifikasi. Periksa konfigurasi email server.');
        }

        return back()->with('success', 'Link verifikasi telah dikirim ke ' . $user->email . '.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password lama yang Anda masukkan salah.',
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        app(ActivityLogService::class)->record(
            'owner.password_updated',
            'Owner ' . $user->name . ' memperbarui password akun.',
            $user
        );

        return redirect()
            ->route('owner.profile.index')
            ->with('success', 'Password Owner berhasil diperbarui.');
    }
}
