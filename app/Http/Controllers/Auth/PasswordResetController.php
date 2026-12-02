<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $inputEmail = strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$inputEmail])->first();

        if ($user) {
            if (!$user->is_active) {
                return back()
                    ->withInput(['email' => $inputEmail])
                    ->withErrors([
                        'email' => 'Akun dengan email ini sedang nonaktif. Silakan hubungi Owner Laundry Station.',
                    ]);
            }

            if ($user->hasPendingInvitation()) {
                return back()
                    ->withInput(['email' => $inputEmail])
                    ->withErrors([
                        'email' => 'Akun pegawai ini belum menyelesaikan aktivasi undangan. Silakan buka email undangan atau minta Owner mengirim ulang undangan.',
                    ]);
            }

            if ($user->needsEmailVerification()) {
                return back()
                    ->withInput(['email' => $inputEmail])
                    ->with('pending_verification_email', $user->email)
                    ->withErrors([
                        'email' => 'Email akun ini belum diverifikasi. Silakan verifikasi email Anda terlebih dahulu sebelum mereset password.',
                    ]);
            }

            try {
                $status = Password::broker()->sendResetLink(['email' => $user->email]);
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim email reset password.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);

                return back()
                    ->withInput(['email' => $inputEmail])
                    ->withErrors([
                        'email' => 'Gagal mengirim email reset password. Periksa konfigurasi email server Anda.',
                    ]);
            }

            if ($status === Password::RESET_THROTTLED) {
                return back()
                    ->withInput(['email' => $inputEmail])
                    ->withErrors([
                        'email' => 'Permintaan terlalu sering. Silakan tunggu sekitar 1 menit sebelum mencoba lagi.',
                    ]);
            }
        }

        return back()->with(
            'status',
            'Jika email terdaftar dan akun aktif, link reset password telah dikirim ke kotak masuk email Anda.'
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'token.required' => 'Token reset password tidak valid.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $inputEmail = strtolower(trim($validated['email']));
        $userRecord = User::query()->whereRaw('LOWER(email) = ?', [$inputEmail])->first();
        $lookupEmail = $userRecord?->email ?? $inputEmail;

        if ($userRecord && !$userRecord->is_active) {
            return back()
                ->withInput(['email' => $inputEmail])
                ->withErrors([
                    'email' => 'Akun ini sedang nonaktif dan tidak dapat mereset password.',
                ]);
        }

        if ($userRecord && ($userRecord->hasPendingInvitation() || $userRecord->needsEmailVerification())) {
            return back()
                ->withInput(['email' => $inputEmail])
                ->withErrors([
                    'email' => 'Akun ini harus menyelesaikan verifikasi/aktivasi email terlebih dahulu.',
                ]);
        }

        $status = Password::broker()->reset(
            [
                'email' => $lookupEmail,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                app(ActivityLogService::class)->record(
                    'password.reset',
                    'Pengguna ' . $user->name . ' (' . $user->role . ') mereset password melalui link email.',
                    $user,
                    ['role' => $user->role]
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if (!Auth::check()) {
                return redirect()
                    ->route('login')
                    ->with('success', 'Password berhasil direset. Silakan login menggunakan password baru Anda.');
            }

            return back()->with('status', 'Password berhasil direset. Anda dapat menggunakan password baru saat login berikutnya.');
        }

        $errorMessage = match ($status) {
            Password::INVALID_TOKEN => 'Link atau token reset password tidak valid atau sudah kedaluwarsa.',
            Password::INVALID_USER => 'Pengguna dengan alamat email tersebut tidak ditemukan.',
            default => 'Gagal mereset password. Silakan minta link reset password baru.',
        };

        return back()
            ->withInput(['email' => $inputEmail])
            ->withErrors(['email' => $errorMessage]);
    }
}
