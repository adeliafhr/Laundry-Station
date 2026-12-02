<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View
    {
        $email = session('pending_verification_email')
            ?? old('email')
            ?? $request->user()?->email;

        return view('auth.verify-email', [
            'email' => $email,
        ]);
    }

    public function verify(Request $request, User $user, string $hash): View|RedirectResponse
    {
        if (!$request->hasValidSignature()) {
            return view('auth.verification-result', [
                'status' => 'error',
                'title' => 'Link Verifikasi Kedaluwarsa',
                'message' => 'Link verifikasi email tidak valid atau sudah kedaluwarsa. Silakan minta link verifikasi baru.',
                'email' => $user->email,
                'showResend' => !$user->hasPendingInvitation(),
            ]);
        }

        $expectedHash = sha1(strtolower(trim((string) $user->email)));
        if (empty($user->email) || !hash_equals($expectedHash, (string) $hash)) {
            return view('auth.verification-result', [
                'status' => 'error',
                'title' => 'Verifikasi Tidak Valid',
                'message' => 'Link verifikasi email tidak cocok dengan alamat email akun saat ini.',
                'email' => $user->email,
                'showResend' => !$user->hasPendingInvitation(),
            ]);
        }

        if (!$user->is_active) {
            return view('auth.verification-result', [
                'status' => 'error',
                'title' => 'Akun Nonaktif',
                'message' => 'Akun ini sedang dalam status nonaktif. Silakan hubungi Owner Laundry Station.',
                'email' => null,
                'showResend' => false,
            ]);
        }

        if ($user->hasPendingInvitation()) {
            return view('auth.verification-result', [
                'status' => 'error',
                'title' => 'Aktivasi Pegawai Diperlukan',
                'message' => 'Akun pegawai baru harus diaktivasi melalui link undangan untuk membuat password sekaligus memverifikasi email.',
                'email' => null,
                'showResend' => false,
            ]);
        }

        $alreadyVerified = $user->hasVerifiedEmail();

        if (!$alreadyVerified || $user->requires_email_verification) {
            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'requires_email_verification' => false,
            ])->save();

            app(ActivityLogService::class)->record(
                'email.verified',
                'Email akun ' . $user->name . ' (' . $user->role . ') berhasil diverifikasi.',
                $user,
                ['role' => $user->role, 'email' => $user->email]
            );
        }

        $successMessage = $alreadyVerified
            ? 'Email Anda sudah terverifikasi sebelumnya. Silakan lanjutkan menggunakan Laundry Station.'
            : 'Email berhasil diverifikasi! Sekarang Anda dapat login ke akun Anda.';

        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            $route = match ($user->role) {
                'owner' => 'owner.dashboard',
                'cashier' => 'cashier.dashboard',
                default => 'customer.dashboard',
            };

            return redirect()->route($route)->with('success', $successMessage);
        }

        if (!Auth::check()) {
            return redirect()->route('login')->with('success', $successMessage);
        }

        return view('auth.verification-result', [
            'status' => 'success',
            'title' => 'Email Terverifikasi',
            'message' => $successMessage,
            'email' => $user->email,
            'showResend' => false,
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && $user->hasPendingInvitation()) {
            return back()
                ->withInput(['email' => $email])
                ->with('pending_verification_email', $email)
                ->withErrors([
                    'email' => 'Akun pegawai ini belum diaktivasi. Silakan buka email undangan pegawai atau minta Owner mengirim ulang undangan.',
                ]);
        }

        if ($user && $user->hasVerifiedEmail()) {
            return redirect()
                ->route('login')
                ->with('success', 'Email tersebut sudah terverifikasi. Silakan langsung login.');
        }

        if ($user && $user->is_active && !$user->hasLocalOrMissingEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim ulang email verifikasi.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);

                return back()
                    ->withInput(['email' => $email])
                    ->with('pending_verification_email', $email)
                    ->withErrors([
                        'email' => 'Gagal mengirim email verifikasi. Periksa konfigurasi email server Anda.',
                    ]);
            }
        }

        return back()
            ->withInput(['email' => $email])
            ->with('pending_verification_email', $email)
            ->with('success', 'Jika alamat email terdaftar dan belum terverifikasi, link verifikasi baru telah dikirim ke email Anda.');
    }
}
