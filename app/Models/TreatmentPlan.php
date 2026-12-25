<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentPlan extends Model
{
    /**
     * @var array<string, string>
     */
    public const DOMAINS = [
        'medical' => 'Medical & Physical Health',
        'psychological' => 'Psychological & Mental Health',
        'behavioural' => 'Behavioural Change',
        'family' => 'Family Relationships',
        'social' => 'Social & Occupational',
        'recovery' => 'Recovery & Relapse Prevention',
    ];

    /**
     * @var array<string, string>
     */
    public const OUTCOME_DOMAINS = [
        'cravings' => 'Cravings Control',
        'withdrawal' => 'Withdrawal Stability',
        'mental_health' => 'Mental Wellbeing',
        'behaviour_change' => 'Behaviour Change',
        'family_relations' => 'Family Relations',
        'motivation' => 'Recovery Motivation',
        'relapse_prevention' => 'Relapse Prevention',
        'social_functioning' => 'Social Functioning',
    ];

    /**
     * @var array<string, string>
     */
    public const APPROVAL_SLOTS = [
        'counsellor' => 'Counsellor',
        'clinical_psychologist' => 'Clinical Psychologist',
        'medical_officer' => 'Medical Officer',
        'house_manager' => 'House Manager',
        'program_manager' => 'Program Manager',
    ];

    protected $fillable = [
        'client_id',
        'admission_id',
        'centre_id',
        'domain_goals',
        'services_selected',
        'recommended_duration',
        'start_date',
        'review_date',
        'lead_clinician_id',
        'outcome_measurements',
        'outcome_clinician_notes',
        'discharge_plan',
        'approvals',
        'final_approved_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'domain_goals' => 'array',
            'services_selected' => 'array',
            'start_date' => 'date',
            'review_date' => 'date',
            'outcome_measurements' => 'array',
            'discharge_plan' => 'array',
            'approvals' => 'array',
            'final_approved_at' => 'datetime',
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

    public function leadClinician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_clinician_id');
    }

    public function signedCount(): int
    {
        $map = $this->approvals ?? [];

        return count(array_filter($map, fn ($s) => ! empty($s['signed_at'])));
    }

    public static function slotForRole(UserRole $role): ?string
    {
        return match ($role) {
            UserRole::Counsellor => 'counsellor',
            UserRole::Psychologist => 'clinical_psychologist',
            UserRole::Doctor => 'medical_officer',
            UserRole::HeadSupervisor => 'house_manager',
            UserRole::ProgramManager, UserRole::Manager => 'program_manager',
            default => null,
        };
    }

    public static function slotForUser(User $user, \App\Services\AuthorizationService $authz): ?string
    {
        if (! $authz->canSignProgramItp($user)) {
            return null;
        }
        if ($authz->hasPermission($user, 'clinical.doctor')) {
            return 'medical_officer';
        }
        if ($authz->hasPermission($user, 'clinical.psychology') && $authz->hasPermission($user, 'clinical.confidential')) {
            return 'clinical_psychologist';
        }
        if ($authz->hasPermission($user, 'clinical.counselling')) {
            return 'counsellor';
        }

        $activeRoleSlugs = $user->roles()->where('roles.is_active', true)->pluck('roles.slug')->all();
        if (in_array('program_manager', $activeRoleSlugs, true) || in_array('manager', $activeRoleSlugs, true)) {
            return 'program_manager';
        }
        if (in_array('head_supervisor', $activeRoleSlugs, true) || in_array('centre_manager', $activeRoleSlugs, true)) {
            return 'house_manager';
        }

        return null;
    }
}
