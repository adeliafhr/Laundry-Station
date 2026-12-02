<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Queue extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'machine_id',
        'queue_date',
        'queue_number',
        'stage',
        'status',
        'confirmation_required',
        'duration_minutes',
        'called_at',
        'confirmation_deadline_at',
        'confirmed_at',
        'confirmed_by',
        'started_at',
        'completed_at',
        'skipped_at',
        'skipped_by',
        'skip_reason',
    ];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'confirmation_required' => 'boolean',
            'called_at' => 'datetime',
            'confirmation_deadline_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function skipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'skipped_by');
    }

    public function machineUsage(): HasOne
    {
        return $this->hasOne(MachineUsage::class);
    }
}
