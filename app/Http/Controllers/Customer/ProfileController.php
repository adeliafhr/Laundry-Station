<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil pelanggan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('customer.profile.index', compact('user'));
    }

    /**
     * Memperbarui informasi profil pelanggan.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user->id),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan pengguna lain.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
        ]);

        $newEmail = !empty($validated['email'])
            ? strtolower(trim($validated['email']))
            : null;
        $emailChanged = strtolower(trim((string) $user->email)) !== (string) ($newEmail ?? '');

        $validated['email'] = $newEmail;

        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged && !empty($user->email) && !$user->hasLocalOrMissingEmail()) {
            try {
                $user->sendEmailVerificationNotification();

                return redirect()
                    ->route('customer.profile.index')
                    ->with('success', 'Informasi profil berhasil diperbarui. Link verifikasi telah dikirim ke email baru Anda.');
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim email verifikasi setelah update profil customer.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()
            ->route('customer.profile.index')
            ->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Mengirim ulang link verifikasi email pelanggan secara sukarela.
     */
    public function sendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()
                ->route('customer.profile.index')
                ->with('success', 'Email Anda sudah terverifikasi.');
        }

        if ($user->hasLocalOrMissingEmail()) {
            return redirect()
                ->route('customer.profile.index')
                ->with('error', 'Harap isi alamat email aktif terlebih dahulu sebelum memverifikasi.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi profil customer.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('customer.profile.index')
                ->with('error', 'Gagal mengirim email verifikasi. Silakan coba lagi nanti.');
        }

        return redirect()
            ->route('customer.profile.index')
            ->with('success', 'Link verifikasi telah dikirim ke ' . $user->email . '.');
    }

    /**
     * Memperbarui password pelanggan.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => [
                'required',
                'string',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Periksa password lama.
        if (!Hash::check(
            $validated['current_password'],
            $user->password
        )) {
            return back()
                ->withErrors([
                    'current_password' => 'Password lama yang kamu masukkan salah.',
                ]);
        }

        // Model User menggunakan casts password => hashed.
        $user->password = $validated['password'];
        $user->save();

        return redirect()
            ->route('customer.profile.index')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
