<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportDispatchLog extends Model
{
    protected $fillable = [
        'client_id',
        'admission_id',
        'guardian_id',
        'report_type',
        'channel',
        'recipient_contact',
        'summary_snapshot',
        'dispatched_by',
        'approved_by',
        'dispatched_at',
    ];

    protected function casts(): array
    {
        return ['dispatched_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(ClientGuardian::class, 'guardian_id');
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }
}
