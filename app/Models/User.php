<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;    

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Kolom yang boleh diisi melalui mass assignment.
     * Saldo stamp, reward, role, dan status akun
     * tidak boleh diubah sembarangan melalui request.
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
    ];

    /**
     * Kolom yang disembunyikan.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe data.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'requires_email_verification' => 'boolean',
            'is_primary_owner' => 'boolean',
            'invitation_accepted_at' => 'datetime',
            'password' => 'hashed',
            'stamps' => 'integer',
            'free_wash_balance' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ==========================================
    // RELASI TRANSAKSI
    // ==========================================

    // Transaksi milik pelanggan
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Transaksi yang dibuat oleh Owner/Kasir
    public function createdTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by');
    }

    // Transaksi yang diverifikasi
    public function verifiedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'verified_by');
    }

    // Transaksi yang pembayaran cash-nya diterima
    public function receivedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'received_by');
    }

    // ==========================================
    // RELASI STAMP DAN REWARD
    // ==========================================

    // Riwayat perolehan stamp
    public function stampHistories(): HasMany
    {
        return $this->hasMany(StampHistory::class);
    }

    // Riwayat penukaran reward
    public function rewardRedemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }

    // ==========================================
    // RELASI NOTIFIKASI DAN AKTIVITAS
    // ==========================================

    // Notifikasi milik pengguna
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // Perangkat yang berlangganan push notification
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    // Riwayat aktivitas pengguna
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ==========================================
    // RELASI OPERASIONAL
    // ==========================================

    // Pengaturan yang terakhir diperbarui
    public function updatedSettings(): HasMany
    {
        return $this->hasMany(SystemSetting::class, 'updated_by');
    }

    // Riwayat kerusakan mesin yang dilaporkan
    public function reportedMaintenances(): HasMany
    {
        return $this->hasMany(
            MachineMaintenance::class,
            'reported_by'
        );
    }

    // Antrean yang dikonfirmasi
    public function confirmedQueues(): HasMany
    {
        return $this->hasMany(Queue::class, 'confirmed_by');
    }

    // Antrean yang dilewati
    public function skippedQueues(): HasMany
    {
        return $this->hasMany(Queue::class, 'skipped_by');
    }

    // ==========================================
    // VERIFIKASI EMAIL, UNDANGAN & RESET PASSWORD
    // ==========================================

    public function invitations(): HasMany
    {
        return $this->hasMany(UserInvitation::class);
    }

    public function isPrimaryOwner(): bool
    {
        if ($this->role !== 'owner') {
            return false;
        }

        if ((bool) $this->is_primary_owner) {
            return true;
        }

        $firstOwnerId = static::query()
            ->where('role', 'owner')
            ->min('id');

        return $firstOwnerId !== null && (int) $this->id === (int) $firstOwnerId;
    }

    public function needsEmailVerification(): bool
    {
        return (bool) $this->requires_email_verification && !$this->hasVerifiedEmail();
    }

    public function hasPendingInvitation(): bool
    {
        return $this->role === 'cashier'
            && (bool) $this->requires_email_verification
            && $this->invitation_accepted_at === null;
    }

    public function hasLocalOrMissingEmail(): bool
    {
        $email = strtolower(trim((string) $this->email));

        return $email === '' || str_ends_with($email, '.local');
    }

    public function canCreateAdditionalOwner(): bool
    {
        return $this->role === 'owner'
            && (bool) $this->is_active
            && ($this->isPrimaryOwner() || $this->hasVerifiedEmail());
    }

    public function sendEmailVerificationNotification(): void
    {
        if (empty($this->email)) {
            return;
        }

        $this->notify(new VerifyEmailNotification());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
