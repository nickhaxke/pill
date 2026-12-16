<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyMealLog extends Model
{
    protected $fillable = [
        'centre_id',
        'meal_date',
        'meal_slot',
        'menu_description',
        'active_headcount',
        'portions_served',
        'special_diet_notes',
        'logged_by',
    ];

    protected function casts(): array
    {
        return [
            'meal_date' => 'date',
            'active_headcount' => 'integer',
            'portions_served' => 'integer',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }
}
