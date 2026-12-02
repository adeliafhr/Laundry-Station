<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\EmployeeInvitationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Owner\ProfileController as OwnerProfileController;
use App\Http\Controllers\Owner\UserManagementController;
use Illuminate\Support\Facades\Route;

// ==========================================
// VERIFIKASI EMAIL (CUSTOMER, OWNER TAMBAHAN, PROFIL)
// ==========================================

Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])
    ->name('verification.notice');

Route::get('/verifikasi-email/{user}/{hash}', [EmailVerificationController::class, 'verify'])
    ->whereNumber('user')
    ->name('verification.verify');

Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:6,1')
    ->name('verification.resend');

// ==========================================
// UNDANGAN PEGAWAI BARU (BUAT PASSWORD + VERIFIKASI EMAIL)
// ==========================================

Route::get('/undangan-pegawai/{user}/{token}', [EmployeeInvitationController::class, 'show'])
    ->whereNumber('user')
    ->name('employee.invitation.show');

Route::post('/undangan-pegawai/{user}/{token}', [EmployeeInvitationController::class, 'accept'])
    ->whereNumber('user')
    ->middleware('throttle:10,1')
    ->name('employee.invitation.accept');

// ==========================================
// LUPA & RESET PASSWORD (CUSTOMER, PEGAWAI, OWNER)
// ==========================================

Route::get('/lupa-password', [PasswordResetController::class, 'showLinkRequestForm'])
    ->name('password.request');

Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:6,1')
    ->name('password.email');

Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
    ->name('password.reset');

Route::post('/reset-password', [PasswordResetController::class, 'reset'])
    ->middleware('throttle:6,1')
    ->name('password.update');

// ==========================================
// TAMBAHAN OWNER: PROFIL, OWNER TAMBAHAN, KIRIM ULANG UNDANGAN/VERIFIKASI
// ==========================================

Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/profil', [OwnerProfileController::class, 'index'])
            ->name('profile.index');

        Route::put('/profil', [OwnerProfileController::class, 'update'])
            ->name('profile.update');

        Route::put('/profil/password', [OwnerProfileController::class, 'updatePassword'])
            ->name('profile.password');

        Route::post('/profil/verifikasi-ulang', [OwnerProfileController::class, 'sendVerification'])
            ->middleware('throttle:6,1')
            ->name('profile.verification.send');

        Route::post('/pemilik', [UserManagementController::class, 'storeOwner'])
            ->name('owners.store');

        Route::post('/pemilik/{user}/kirim-verifikasi', [UserManagementController::class, 'resendOwnerVerification'])
            ->middleware('throttle:6,1')
            ->name('owners.verification.resend');

        Route::post('/karyawan/{user}/kirim-undangan', [UserManagementController::class, 'resendEmployeeInvitation'])
            ->middleware('throttle:6,1')
            ->name('employees.invitation.resend');
    });

// ==========================================
// TAMBAHAN CUSTOMER: KIRIM VERIFIKASI OPSIONAL DARI PROFIL
// ==========================================

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::post('/profil/verifikasi-ulang', [CustomerProfileController::class, 'sendVerification'])
            ->middleware('throttle:6,1')
            ->name('profile.verification.send');
    });
