<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseRetirement extends Model
{
    protected $fillable = [
        'disbursement_id',
        'actual_spent',
        'change_returned',
        'excess_reimbursed',
        'receipt_photo_paths',
        'after_work_photo_path',
        'notes',
        'submitted_by',
        'submitted_at',
        'verified_by',
        'verified_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'actual_spent' => 'decimal:2',
            'change_returned' => 'decimal:2',
            'excess_reimbursed' => 'decimal:2',
            'receipt_photo_paths' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function disbursement(): BelongsTo
    {
        return $this->belongsTo(ExpenseDisbursement::class, 'disbursement_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
