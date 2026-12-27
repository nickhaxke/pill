<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AftercareFollowup extends Model
{
    protected $fillable = [
        'client_id',
        'admission_id',
        'centre_id',
        'assigned_to',
        'followup_date',
        'milestone_stage',
        'completed_at',
        'readmission_referred_at',
        'contact_channel',
        'contact_person',
        'sobriety_status',
        'risk_level',
        'recovery_indicators',
        'notes',
        'next_followup_date',
        'status',
        'logged_by',
    ];

    protected function casts(): array
    {
        return [
            'followup_date' => 'date',
            'next_followup_date' => 'date',
            'completed_at' => 'datetime',
            'readmission_referred_at' => 'datetime',
            'recovery_indicators' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    public static function suggestMilestone(?CarbonInterface $dischargeDate): string
    {
        if (! $dischargeDate) {
            return 'month_1';
        }

        $days = (int) $dischargeDate->diffInDays(today(), false);

        return match (true) {
            $days <= 45 => 'month_1',
            $days <= 120 => 'month_3',
            $days <= 240 => 'month_6',
            $days <= 400 => 'month_12',
            default => 'ad_hoc',
        };
    }

    public static function milestoneLabel(?string $stage): string
    {
        return match ($stage) {
            'month_1' => 'Month 1',
            'month_3' => 'Month 3',
            'month_6' => 'Month 6',
            'month_12' => 'Month 12',
            'ad_hoc' => 'Ad-Hoc',
            default => 'Check-In',
        };
    }

    public static function channelLabel(?string $channel): string
    {
        return match ($channel) {
            'phone' => 'Phone Call',
            'whatsapp' => 'WhatsApp',
            'family_call' => 'Family Call',
            'visit' => 'Centre / Home Visit',
            'alumni_group' => 'Alumni 12-Step Group',
            default => ucfirst(str_replace('_', ' ', (string) $channel)),
        };
    }

    public static function contactPersonLabel(?string $person): string
    {
        return match ($person) {
            'client' => 'Alumnus Directly',
            'guardian_family' => 'Parent / Guardian',
            'sponsor' => 'Sponsor / Mentor',
            'both' => 'Alumnus & Family',
            default => 'Alumnus',
        };
    }
}
