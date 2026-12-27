<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_code',
        'first_name',
        'middle_name',
        'last_name',
        'full_name',
        'alias_name',
        'gender',
        'dob',
        'phone',
        'home_phone',
        'secondary_phone',
        'email',
        'national_id',
        'photo_path',
        'home_address',
        'tribe',
        'region',
        'district_ward',
        'ward',
        'marital_status',
        'children_count',
        'education_level',
        'profession',
        'occupation',
        'physical_disability',
        'religion',
        'referral_source',
        'legal_status',
        'criminal_record_flag',
        'criminal_record_notes',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'primary_substance',
        'secondary_substances',
        'substance_profile',
        'substance_duration',
        'substance_route',
        'substance_frequency',
        'substance_dosage',
        'last_use_date',
        'prior_rehab_history',
        'prior_treatments',
        'relapse_reason',
        'motivation_notes',
        'allergies',
        'chronic_conditions',
        'medical_conditions_profile',
        'consent_signed',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'last_use_date' => 'date',
            'children_count' => 'integer',
            'criminal_record_flag' => 'boolean',
            'substance_profile' => 'array',
            'prior_treatments' => 'array',
            'medical_conditions_profile' => 'array',
            'consent_signed' => 'boolean',
        ];
    }

    /**
     * @return array{first_name: ?string, middle_name: ?string, last_name: ?string, full_name: string}
     */
    public static function resolveNameParts(?string $firstName, ?string $middleName, ?string $lastName, ?string $fallbackFull = null): array
    {
        $first = trim((string) $firstName);
        $middle = trim((string) $middleName);
        $last = trim((string) $lastName);

        if ($first !== '' || $last !== '') {
            $full = trim(implode(' ', array_filter([$first, $middle, $last], fn ($p) => $p !== '')));

            return [
                'first_name' => $first !== '' ? $first : null,
                'middle_name' => $middle !== '' ? $middle : null,
                'last_name' => $last !== '' ? $last : null,
                'full_name' => $full !== '' ? $full : trim((string) $fallbackFull),
            ];
        }

        $raw = trim((string) $fallbackFull);
        $parts = preg_split('/\s+/', $raw) ?: [];
        $pFirst = $parts[0] ?? null;
        $pLast = count($parts) > 1 ? $parts[count($parts) - 1] : null;
        $pMiddle = count($parts) > 2 ? implode(' ', array_slice($parts, 1, -1)) : null;

        return [
            'first_name' => $pFirst ?: null,
            'middle_name' => $pMiddle ?: null,
            'last_name' => $pLast ?: null,
            'full_name' => $raw,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(ClientGuardian::class);
    }

    public function primaryGuardian(): HasOne
    {
        return $this->hasOne(ClientGuardian::class)->where('is_primary', true);
    }

    public function sponsorGuardian(): HasOne
    {
        return $this->hasOne(ClientGuardian::class)->whereIn('role_type', ['sponsor', 'both'])->orderByRaw("CASE WHEN role_type = 'sponsor' THEN 0 ELSE 1 END");
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class)->orderByDesc('admitted_at');
    }

    public function activeAdmission(): HasOne
    {
        return $this->hasOne(Admission::class)->where('admission_status', 'active')->latestOfMany('id');
    }

    public function latestAdmission(): HasOne
    {
        return $this->hasOne(Admission::class)->latestOfMany('id');
    }

    public function opdConsultations(): HasMany
    {
        return $this->hasMany(OpdConsultation::class)->orderByDesc('visit_date');
    }

    public function rollCalls(): HasMany
    {
        return $this->hasMany(DailyRollCall::class);
    }

    public function aftercareFollowups(): HasMany
    {
        return $this->hasMany(AftercareFollowup::class)->orderByDesc('followup_date')->orderByDesc('id');
    }

    public function latestAftercareFollowup(): HasOne
    {
        return $this->hasOne(AftercareFollowup::class)->latestOfMany('id');
    }

    public function sessionAttendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function behaviorIncidents(): HasMany
    {
        return $this->hasMany(BehaviorIncident::class)->orderByDesc('occurred_at');
    }

    public function medicalConsultations(): HasMany
    {
        return $this->hasMany(MedicalConsultation::class)->orderByDesc('consulted_at');
    }

    public function labRecords(): HasMany
    {
        return $this->hasMany(ClinicalLabRecord::class)->orderByDesc('tested_at');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class)->orderByDesc('start_date');
    }

    public function medicationAdministrations(): HasMany
    {
        return $this->hasMany(MedicationAdministration::class)->orderByDesc('administered_at');
    }

    public function nursingVitals(): HasMany
    {
        return $this->hasMany(NursingVital::class)->orderByDesc('recorded_at');
    }

    public function therapySessions(): HasMany
    {
        return $this->hasMany(TherapySession::class)->orderByDesc('session_date');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(ClientAssessment::class)->latest('id');
    }

    public function latestAssessment(): HasOne
    {
        return $this->hasOne(ClientAssessment::class)->latestOfMany('id');
    }

    public function screeningScores(): HasMany
    {
        return $this->hasMany(ClientScreeningScore::class)->orderByDesc('screened_at')->orderByDesc('id');
    }

    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class)->latest('id');
    }

    public function latestTreatmentPlan(): HasOne
    {
        return $this->hasOne(TreatmentPlan::class)->latestOfMany('id');
    }

    public function billingAgreements(): HasMany
    {
        return $this->hasMany(ClientBillingAgreement::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(ClientInvoice::class)->orderByDesc('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ClientPayment::class)->orderByDesc('paid_at');
    }

    public function pocketTransactions(): HasMany
    {
        return $this->hasMany(ClientPocketTransaction::class)->orderByDesc('id');
    }

    public function visitsAndPasses(): HasMany
    {
        return $this->hasMany(ResidentVisitPass::class)->orderByDesc('started_at');
    }

    public function pocketMoneyBalance(): float
    {
        $latest = $this->pocketTransactions()->first();

        return $latest ? (float) $latest->balance_after : 0.0;
    }

    public function reportDispatchLogs(): HasMany
    {
        return $this->hasMany(ReportDispatchLog::class)->orderByDesc('dispatched_at');
    }

    public function outstandingBalance(): float
    {
        return (float) $this->invoices()
            ->whereNotIn('status', ['voided', 'waived'])
            ->get()
            ->sum(fn (ClientInvoice $inv) => $inv->balanceDue());
    }

    public function displayName(): string
    {
        return $this->alias_name ? "{$this->full_name} ({$this->alias_name})" : $this->full_name;
    }

    public function ageYears(): ?int
    {
        return $this->dob ? (int) $this->dob->age : null;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('files.client.photo', $this) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->full_name)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1).substr($parts[1], 0, 1));
        }

        return strtoupper(substr($this->full_name, 0, 2));
    }

    public function substancesSummary(): string
    {
        if (! empty($this->substance_profile) && is_array($this->substance_profile)) {
            $names = collect($this->substance_profile)
                ->sortByDesc(fn ($row) => ! empty($row['is_primary']))
                ->pluck('name')
                ->filter()
                ->all();
            if (! empty($names)) {
                return implode(' + ', $names);
            }
        }

        return $this->secondary_substances
            ? "{$this->primary_substance} + {$this->secondary_substances}"
            : $this->primary_substance;
    }

    public function admissionIntakes(): HasMany
    {
        return $this->hasMany(AdmissionIntake::class)->orderByDesc('arrival_at');
    }

    public function latestIntake(): HasOne
    {
        return $this->hasOne(AdmissionIntake::class)->latestOfMany('id');
    }

    public function cautionDeposits(): HasMany
    {
        return $this->hasMany(ClientCautionDeposit::class)->orderByDesc('id');
    }

    public function currentCentreId(): ?int
    {
        $admission = $this->activeAdmission ?? $this->latestAdmission;
        if ($admission) {
            return (int) $admission->centre_id;
        }

        $intake = $this->admissionIntakes()->latest('id')->first();
        if ($intake) {
            return (int) $intake->centre_id;
        }

        $opd = $this->opdConsultations()->latest('id')->first();

        return $opd ? (int) $opd->centre_id : null;
    }
}
