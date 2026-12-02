<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class RewardRedemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'stamps_used',
        'status',
        'redeemed_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'stamps_used' => 'integer',
            'redeemed_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, 'reward_redemption_id');
    }
}
