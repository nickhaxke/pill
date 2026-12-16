<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientScreeningScore extends Model
{
    /**
     * @var array<string, string>
     */
    public const TOOLS = [
        'AUDIT' => 'Alcohol Use Disorders (AUDIT)',
        'ASSIST' => 'Substance Involvement (ASSIST)',
        'DAST-10' => 'Drug Abuse Screening (DAST-10)',
        'PHQ-9' => 'Depression Severity (PHQ-9)',
        'GAD-7' => 'Generalized Anxiety (GAD-7)',
        'PCL-5' => 'Trauma / PTSD (PCL-5)',
        'C-SSRS' => 'Suicide Severity (C-SSRS)',
        'CIWA-Ar' => 'Alcohol Withdrawal (CIWA-Ar)',
        'COWS' => 'Opioid Withdrawal (COWS)',
    ];

    protected $fillable = [
        'client_id',
        'admission_id',
        'centre_id',
        'tool_code',
        'screened_at',
        'score',
        'interpretation',
        'action_plan',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'screened_at' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
