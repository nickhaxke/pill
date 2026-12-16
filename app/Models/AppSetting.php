<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'value_type',
        'label',
        'updated_by',
    ];

    public static function getVal(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public static function boolVal(string $key, bool $default = false): bool
    {
        $val = static::getVal($key);
        if ($val === null) {
            return $default;
        }

        return in_array((string) $val, ['1', 'true', 'yes', 'on'], true);
    }

    public static function intVal(string $key, int $default = 0): int
    {
        $val = static::getVal($key);

        return $val === null ? $default : (int) $val;
    }

    public static function setVal(string $key, mixed $value, ?int $userId = null): void
    {
        static::where('key', $key)->update([
            'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
            'updated_by' => $userId,
        ]);
    }
}
