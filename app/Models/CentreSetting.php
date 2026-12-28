<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentreSetting extends Model
{
    protected $fillable = [
        'centre_id',
        'category',
        'key',
        'value',
        'value_type',
        'updated_by',
    ];

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getForCentre(int $centreId, string $key, ?string $default = null): ?string
    {
        $row = static::where('centre_id', $centreId)->where('key', $key)->first();

        return $row ? $row->value : $default;
    }
}
