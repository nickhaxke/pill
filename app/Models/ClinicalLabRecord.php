<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalLabRecord extends Model
{
    protected $fillable = [
        'centre_id',
        'admission_id',
        'client_id',
        'consultation_id',
        'test_type',
        'facility_name',
        'tested_at',
        'result_summary',
        'attachment_path',
        'is_confidential',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'tested_at' => 'date',
            'is_confidential' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
