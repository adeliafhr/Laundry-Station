<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    use HasFactory;

    protected $table = 'system_settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
        'updated_by',
    ];


    /** Ambil nilai pengaturan integer dengan nilai cadangan. */
    public static function intValue(string $key, int $default): int
    {
        $value = static::query()->where('key', $key)->value('value');

        return is_numeric($value) ? (int) $value : $default;
    }

    /** Ambil nilai pengaturan boolean dengan nilai cadangan. */
    public static function boolValue(string $key, bool $default = false): bool
    {
        $value = static::query()->where('key', $key)->value('value');

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
