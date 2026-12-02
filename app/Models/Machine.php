<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_code',
        'type',
        'capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:2',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MachineUsage::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(MachineMaintenance::class);
    }
    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }
}
