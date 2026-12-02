<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'user_id',
        'service_id',
        'created_by',
        'verified_by',
        'received_by',
        'reward_redemption_id',
        'weight_input',
        'actual_weight',
        'piece_count',
        'subtotal',
        'discount_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'paid_at',
        'status',
        'notes',
        'submitted_at',
        'verified_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_input' => 'decimal:2',
            'actual_weight' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // Pelanggan pemilik transaksi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Layanan yang dipilih
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // Pembuat transaksi
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Kasir yang memverifikasi transaksi
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Kasir yang menerima pembayaran
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    // Reward yang digunakan
    public function rewardRedemption(): BelongsTo
    {
        return $this->belongsTo(
            RewardRedemption::class,
            'reward_redemption_id'
        );
    }

    // Antrean transaksi
    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }
}
