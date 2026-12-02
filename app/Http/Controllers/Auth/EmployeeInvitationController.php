<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class EmployeeInvitationController extends Controller
{
    public function show(Request $request, User $user, string $token): View
    {
        if (!$request->hasValidSignature() || $user->role !== 'cashier' || !$user->is_active) {
            return view('auth.invitation-result', [
                'status' => 'error',
                'title' => 'Undangan Tidak Valid atau Kedaluwarsa',
                'message' => 'Link undangan pegawai ini tidak valid, akun nonaktif, atau link telah kedaluwarsa. Silakan minta Owner mengirim ulang undangan.',
            ]);
        }

        $tokenHash = hash('sha256', $token);
        $invitation = UserInvitation::query()
            ->where('user_id', $user->id)
            ->where('token', $tokenHash)
            ->latest('id')
            ->first();

        if ($invitation && $invitation->accepted_at !== null) {
            return view('auth.invitation-result', [
                'status' => 'success',
                'title' => 'Akun Sudah Diaktivasi',
                'message' => 'Anda sudah membuat password dan memverifikasi email sebelumnya. Silakan login menggunakan username dan password Anda.',
            ]);
        }

        if (!$invitation || !$invitation->isPending()) {
            return view('auth.invitation-result', [
                'status' => 'error',
                'title' => 'Undangan Sudah Kedaluwarsa',
                'message' => 'Link undangan ini sudah kedaluwarsa atau telah digantikan dengan undangan terbaru. Silakan minta Owner mengirim ulang undangan.',
            ]);
        }

        $submitUrl = URL::temporarySignedRoute(
            'employee.invitation.accept',
            $invitation->expires_at,
            [
                'user' => $user->id,
                'token' => $token,
            ]
        );

        return view('auth.employee-invitation', [
            'user' => $user,
            'submitUrl' => $submitUrl,
            'expiresAt' => $invitation->expires_at,
        ]);
    }

    public function accept(Request $request, User $user, string $token): View|RedirectResponse
    {
        if (!$request->hasValidSignature() || $user->role !== 'cashier' || !$user->is_active) {
            return view('auth.invitation-result', [
                'status' => 'error',
                'title' => 'Undangan Tidak Valid atau Kedaluwarsa',
                'message' => 'Link undangan pegawai tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $tokenHash = hash('sha256', $token);

        $activated = DB::transaction(function () use ($user, $tokenHash, $validated): bool {
            $invitation = UserInvitation::query()
                ->where('user_id', $user->id)
                ->where('token', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (!$invitation || !$invitation->isPending()) {
                return false;
            }

            $now = now();

            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'email_verified_at' => $now,
                'requires_email_verification' => false,
                'invitation_accepted_at' => $now,
            ])->save();

            $invitation->accepted_at = $now;
            $invitation->save();

            UserInvitation::query()
                ->where('user_id', $user->id)
                ->whereNull('accepted_at')
                ->where('id', '!=', $invitation->id)
                ->update(['expires_at' => $now]);

            return true;
        });

        if (!$activated) {
            return view('auth.invitation-result', [
                'status' => 'error',
                'title' => 'Undangan Sudah Tidak Berlaku',
                'message' => 'Undangan ini sudah digunakan atau telah kedaluwarsa. Silakan hubungi Owner jika membutuhkan undangan baru.',
            ]);
        }

        app(ActivityLogService::class)->record(
            'employee.activated',
            'Pegawai ' . $user->name . ' menyelesaikan pembuatan password dan verifikasi email.',
            $user,
            ['username' => $user->username, 'email' => $user->email]
        );

        $successMessage = 'Password berhasil dibuat dan email Anda telah terverifikasi. Silakan login menggunakan username Anda.';

        if (!Auth::check()) {
            return redirect()->route('login')->with('success', $successMessage);
        }

        return view('auth.invitation-result', [
            'status' => 'success',
            'title' => 'Aktivasi Pegawai Berhasil',
            'message' => $successMessage,
        ]);
    }
}
