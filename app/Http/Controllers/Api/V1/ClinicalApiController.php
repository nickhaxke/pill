<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AftercareFollowup;
use App\Models\Client;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\Prescription;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\DoctorClinicalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalApiController extends Controller
{
    public function overview(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->canViewClinicalChart($user), 403, 'Clinical chart access restricted (Option A).');

        $centreIds = $authz->accessibleClinicalCentreIds($user);
        if (empty($centreIds)) {
            $centreIds = $user->accessibleCentreIds();
        }
        if (empty($centreIds)) {
            return response()->json([
                'ok' => true,
                'kpis' => [
                    'incoming_arrivals' => 0,
                    'active_residents' => 0,
                    'today_vitals' => 0,
                    'abnormal_vitals' => 0,
                    'active_prescriptions' => 0,
                    'consultations_count' => 0,
                    'aftercare_due' => 0,
                ],
                'can_doctor' => $authz->hasPermission($user, 'clinical.doctor'),
                'incoming_arrivals' => [],
                'residents' => [],
                'vitals' => [],
                'mar_prescriptions' => [],
                'consultations' => [],
                'aftercare' => [],
            ]);
        }

        $admissions = Admission::with(['client:id,client_code,full_name,gender,primary_substance,allergies', 'centre:id,code,name', 'bed:id,room_name,bed_label'])
            ->whereIn('centre_id', $centreIds)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->limit(80)
            ->get();

        $residents = $admissions->map(fn (Admission $a) => [
            'admission_id' => (int) $a->id,
            'client_id' => (int) $a->client_id,
            'centre_id' => (int) $a->centre_id,
            'centre_code' => (string) ($a->centre?->code ?? '—'),
            'client_code' => (string) ($a->client?->client_code ?? ''),
            'full_name' => (string) ($a->client?->full_name ?? 'Resident'),
            'room_bed' => $a->bed ? ($a->bed->room_name.' · '.$a->bed->bed_label) : 'No bed',
            'primary_substance' => (string) ($a->client?->primary_substance ?? ''),
            'allergies' => (string) ($a->client?->allergies ?? ''),
        ])->values();

        $vitals = NursingVital::with(['client:id,client_code,full_name', 'nurse:id,name'])
            ->whereIn('centre_id', $centreIds)
            ->latest('recorded_at')
            ->limit(40)
            ->get()
            ->map(fn (NursingVital $v) => [
                'id' => (int) $v->id,
                'client_id' => (int) $v->client_id,
                'client_name' => (string) ($v->client?->full_name ?? 'Client'),
                'client_code' => (string) ($v->client?->client_code ?? ''),
                'bp' => ($v->bp_systolic && $v->bp_diastolic) ? "{$v->bp_systolic}/{$v->bp_diastolic}" : '—',
                'pulse' => $v->pulse,
                'temp_c' => $v->temp_c !== null ? (float) $v->temp_c : null,
                'weight_kg' => $v->weight_kg !== null ? (float) $v->weight_kg : null,
                'withdrawal_score' => $v->withdrawal_score,
                'nursing_note' => (string) ($v->nursing_note ?? ''),
                'is_abnormal' => (bool) $v->is_abnormal_flagged,
                'nurse_name' => (string) ($v->nurse?->name ?? 'Nurse'),
                'recorded_at' => $v->recorded_at?->format('d M, H:i') ?? '',
            ])->values();

        $todayStr = today()->toDateString();
        $todayAdminMap = MedicationAdministration::whereIn('centre_id', $centreIds)
            ->whereDate('scheduled_date', $todayStr)
            ->get()
            ->groupBy('prescription_id');

        $prescriptions = Prescription::with(['client:id,client_code,full_name', 'doctor:id,name'])
            ->whereIn('centre_id', $centreIds)
            ->where('status', 'active')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(function (Prescription $p) use ($todayAdminMap): array {
                $givenToday = ($todayAdminMap->get($p->id) ?? collect())->mapWithKeys(
                    fn (MedicationAdministration $m) => [$m->slot => $m->status]
                )->all();

                return [
                    'id' => (int) $p->id,
                    'client_id' => (int) $p->client_id,
                    'client_name' => (string) ($p->client?->full_name ?? 'Resident'),
                    'client_code' => (string) ($p->client?->client_code ?? ''),
                    'drug_name' => (string) $p->drug_name,
                    'strength' => (string) ($p->strength ?? ''),
                    'dosage' => (string) ($p->dosage ?? ''),
                    'route' => (string) ($p->route ?? 'Oral'),
                    'frequency' => $p->frequencySummary(),
                    'slots' => [
                        'morning' => (bool) $p->freq_morning,
                        'noon' => (bool) $p->freq_noon,
                        'evening' => (bool) $p->freq_evening,
                        'night' => (bool) $p->freq_night,
                    ],
                    'today_statuses' => $givenToday,
                    'doctor_name' => (string) ($p->doctor?->name ?? ''),
                ];
            })->values();

        $consultations = MedicalConsultation::with(['client:id,client_code,full_name', 'doctor:id,name'])
            ->whereIn('centre_id', $centreIds)
            ->latest('consulted_at')
            ->limit(30)
            ->get()
            ->map(fn (MedicalConsultation $mc) => [
                'id' => (int) $mc->id,
                'client_name' => (string) ($mc->client?->full_name ?? 'Client'),
                'client_code' => (string) ($mc->client?->client_code ?? ''),
                'review_type' => (string) ($mc->review_type ?? 'routine'),
                'chief_complaint' => (string) ($mc->chief_complaint ?? ''),
                'diagnosis' => (string) ($mc->diagnosis ?? ''),
                'treatment_plan' => (string) ($mc->treatment_plan ?? ''),
                'doctor_name' => (string) ($mc->doctor?->name ?? 'Doctor'),
                'consulted_at' => $mc->consulted_at?->format('d M Y, H:i') ?? '',
                'follow_up_date' => $mc->follow_up_date?->toDateString() ?? '',
            ])->values();

        $aftercare = AftercareFollowup::with(['client:id,client_code,full_name', 'logger:id,name'])
            ->whereIn('centre_id', $centreIds)
            ->latest('followup_date')
            ->limit(30)
            ->get()
            ->map(fn (AftercareFollowup $af) => [
                'id' => (int) $af->id,
                'client_id' => (int) $af->client_id,
                'client_name' => (string) ($af->client?->full_name ?? 'Alumnus'),
                'client_code' => (string) ($af->client?->client_code ?? ''),
                'milestone' => AftercareFollowup::milestoneLabel($af->milestone_stage),
                'channel' => AftercareFollowup::channelLabel($af->contact_channel),
                'sobriety_status' => (string) ($af->sobriety_status ?? 'sober'),
                'risk_level' => (string) ($af->risk_level ?? 'low'),
                'notes' => (string) ($af->notes ?? ''),
                'followup_date' => $af->followup_date?->format('d M Y') ?? '',
                'next_followup_date' => $af->next_followup_date?->format('d M Y') ?? '',
            ])->values();

        $incomingArrivals = AdmissionIntake::with(['client:id,client_code,full_name,gender,phone,primary_substance,allergies', 'centre:id,code,name'])
            ->whereIn('centre_id', $centreIds)
            ->whereNull('admission_id')
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ])
            ->orderByDesc('emergency_flag')
            ->latest('arrival_at')
            ->limit(40)
            ->get()
            ->map(fn (AdmissionIntake $i) => [
                'id' => (int) $i->id,
                'intake_ref' => (string) $i->intake_ref,
                'centre_id' => (int) $i->centre_id,
                'centre_code' => (string) ($i->centre?->code ?? '—'),
                'centre_name' => (string) ($i->centre?->name ?? '—'),
                'client_id' => (int) $i->client_id,
                'client_code' => (string) ($i->client?->client_code ?? ''),
                'client_name' => (string) ($i->client?->full_name ?? 'Client'),
                'gender' => (string) ($i->client?->gender ?? ''),
                'primary_substance' => (string) ($i->client?->primary_substance ?? ''),
                'reason_for_rehab' => (string) ($i->reason_for_rehab ?? ''),
                'intake_stage' => (string) $i->intake_stage,
                'stage_label' => ucwords(str_replace('_', ' ', (string) $i->intake_stage)),
                'emergency_flag' => (bool) $i->emergency_flag,
                'emergency_notes' => (string) ($i->emergency_notes ?? ''),
                'arrival_at' => $i->arrival_at?->format('d M Y, H:i') ?? '',
            ])->values();

        return response()->json([
            'ok' => true,
            'can_doctor' => $authz->hasPermission($user, 'clinical.doctor'),
            'kpis' => [
                'incoming_arrivals' => $incomingArrivals->count(),
                'active_residents' => $residents->count(),
                'today_vitals' => NursingVital::whereIn('centre_id', $centreIds)->whereDate('recorded_at', today())->count(),
                'abnormal_vitals' => NursingVital::whereIn('centre_id', $centreIds)->where('is_abnormal_flagged', true)->whereDate('recorded_at', '>=', now()->subDays(7))->count(),
                'active_prescriptions' => $prescriptions->count(),
                'consultations_count' => $consultations->count(),
                'aftercare_due' => AftercareFollowup::whereIn('centre_id', $centreIds)->whereDate('next_followup_date', '<=', today())->count(),
            ],
            'incoming_arrivals' => $incomingArrivals,
            'residents' => $residents,
            'vitals' => $vitals,
            'mar_prescriptions' => $prescriptions,
            'consultations' => $consultations,
            'aftercare' => $aftercare,
        ]);
    }

    public function storeVital(Request $request, AuthorizationService $authz, AlertService $alerts): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['clinical.nurse', 'clinical.doctor']), 403, 'Unauthorized to record nursing vitals.');

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:280'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:180'],
            'pulse' => ['nullable', 'integer', 'min:25', 'max:240'],
            'temp_c' => ['nullable', 'numeric', 'min:32', 'max:43'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'withdrawal_score' => ['nullable', 'integer', 'min:0', 'max:67'],
            'nursing_note' => ['nullable', 'string', 'max:1000'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $sys = isset($data['bp_systolic']) ? (int) $data['bp_systolic'] : null;
        $dia = isset($data['bp_diastolic']) ? (int) $data['bp_diastolic'] : null;
        $pulse = isset($data['pulse']) ? (int) $data['pulse'] : null;
        $temp = isset($data['temp_c']) ? (float) $data['temp_c'] : null;

        $isAbnormal = ($sys !== null && ($sys >= 160 || $sys <= 85))
            || ($dia !== null && ($dia >= 100 || $dia <= 55))
            || ($temp !== null && ($temp >= 38.0 || $temp <= 35.0))
            || ($pulse !== null && ($pulse >= 120 || $pulse <= 45));

        $vital = NursingVital::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'nurse_id' => $user->id,
            'recorded_at' => $data['recorded_at'] ?? now(),
            'bp_systolic' => $sys,
            'bp_diastolic' => $dia,
            'pulse' => $pulse,
            'temp_c' => $temp,
            'weight_kg' => $data['weight_kg'] ?? null,
            'withdrawal_score' => $data['withdrawal_score'] ?? null,
            'nursing_note' => $data['nursing_note'] ?? null,
            'is_abnormal_flagged' => $isAbnormal,
        ]);

        if ($isAbnormal) {
            AlertService::notifyCentreDoctors(
                (int) $admission->centre_id,
                'Abnormal Nursing Vitals Alert',
                ($admission->client?->full_name ?? 'Resident')." recorded abnormal vitals (BP {$sys}/{$dia}, Pulse {$pulse}, Temp {$temp}°C)."
            );
        }

        AuditLogger::record('api.clinical.vital_recorded', $vital, (int) $admission->centre_id);

        return response()->json([
            'ok' => true,
            'id' => (int) $vital->id,
            'is_abnormal' => $isAbnormal,
            'message' => $isAbnormal
                ? 'Vitals saved & flagged ABNORMAL. Doctor notified immediately.'
                : 'Nursing vitals recorded cleanly.',
        ], 201);
    }

    public function storeMar(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['clinical.nurse', 'clinical.doctor']), 403, 'Unauthorized to administer MAR.');

        $data = $request->validate([
            'prescription_id' => ['required', 'integer', 'exists:prescriptions,id'],
            'slot' => ['required', 'in:morning,noon,evening,night'],
            'status' => ['required', 'in:given,refused,missed,held'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $rx = Prescription::findOrFail((int) $data['prescription_id']);

        $mar = MedicationAdministration::updateOrCreate(
            [
                'prescription_id' => $rx->id,
                'scheduled_date' => today()->toDateString(),
                'slot' => $data['slot'],
            ],
            [
                'admission_id' => $rx->admission_id,
                'client_id' => $rx->client_id,
                'centre_id' => $rx->centre_id,
                'status' => $data['status'],
                'administered_at' => now(),
                'nurse_id' => $user->id,
                'note' => $data['note'] ?? null,
            ]
        );

        AuditLogger::record('api.clinical.mar_logged', $mar, (int) $rx->centre_id);

        return response()->json([
            'ok' => true,
            'id' => (int) $mar->id,
            'message' => "{$rx->drug_name} ({$data['slot']}) marked as {$data['status']}.",
        ], 201);
    }

    public function storeConsultation(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403, 'Only Doctors may record medical consultations.');

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'review_type' => ['nullable', 'string', 'max:60'],
            'chief_complaint' => ['required', 'string', 'max:1000'],
            'clinical_findings' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'treatment_plan' => ['required', 'string', 'max:2000'],
            'parent_safe_note' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        $admission = Admission::findOrFail((int) $data['admission_id']);

        $consult = MedicalConsultation::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'doctor_id' => $user->id,
            'consulted_at' => now(),
            'review_type' => $data['review_type'] ?? 'routine',
            'review_status' => 'finalized',
            'chief_complaint' => $data['chief_complaint'],
            'clinical_findings' => $data['clinical_findings'] ?? null,
            'diagnosis' => $data['diagnosis'],
            'treatment_plan' => $data['treatment_plan'],
            'parent_safe_note' => $data['parent_safe_note'] ?? null,
            'follow_up_date' => $data['follow_up_date'] ?? null,
            'finalized_by' => $user->id,
            'finalized_at' => now(),
        ]);

        AuditLogger::record('api.clinical.consultation_created', $consult, (int) $admission->centre_id);

        return response()->json([
            'ok' => true,
            'id' => (int) $consult->id,
            'message' => 'Clinical consultation saved.',
        ], 201);
    }

    public function storeAftercare(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['clinical.doctor', 'clinical.nurse', 'clinical.therapy', 'clients.view']), 403);

        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'milestone_stage' => ['nullable', 'in:month_1,month_3,month_6,month_12,ad_hoc'],
            'contact_channel' => ['nullable', 'in:phone,whatsapp,family_call,visit,alumni_group'],
            'sobriety_status' => ['required', 'in:sober,at_risk,relapsed,unreachable'],
            'risk_level' => ['required', 'in:low,moderate,high'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'next_followup_date' => ['nullable', 'date'],
        ]);

        $client = Client::with('activeAdmission')->findOrFail((int) $data['client_id']);
        $centreId = $client->currentCentreId() ?? $scope->activeFormCentreId($user);

        $af = AftercareFollowup::create([
            'client_id' => $client->id,
            'admission_id' => $client->activeAdmission?->id,
            'centre_id' => $centreId,
            'assigned_to' => $user->id,
            'followup_date' => today(),
            'milestone_stage' => $data['milestone_stage'] ?? 'ad_hoc',
            'completed_at' => now(),
            'contact_channel' => $data['contact_channel'] ?? 'phone',
            'contact_person' => 'client',
            'sobriety_status' => $data['sobriety_status'],
            'risk_level' => $data['risk_level'],
            'notes' => $data['notes'] ?? null,
            'next_followup_date' => $data['next_followup_date'] ?? null,
            'status' => 'completed',
            'logged_by' => $user->id,
        ]);

        AuditLogger::record('api.clinical.aftercare_logged', $af, (int) $centreId);

        return response()->json([
            'ok' => true,
            'id' => (int) $af->id,
            'message' => 'Aftercare check-in recorded.',
        ], 201);
    }

    public function recordSectionR(Request $request, AdmissionIntake $intake, DoctorClinicalService $doctorSvc): JsonResponse
    {
        $data = $request->validate([
            'submit_mode' => ['nullable', 'in:draft,finalize'],
            'clearance_status' => ['required', 'in:cleared,detox_supervision,special_observation,not_fit_external_referral'],
            'clearance_summary' => ['required', 'string', 'max:2000'],
            'presenting_problem' => ['nullable', 'string', 'max:1500'],
            'clinical_impression' => ['nullable', 'string', 'max:1500'],
            'withdrawal_risk_level' => ['nullable', 'in:none,mild,moderate,severe'],
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:280'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:180'],
            'pulse' => ['nullable', 'integer', 'min:25', 'max:240'],
            'temp_c' => ['nullable', 'numeric', 'min:32', 'max:43'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'withdrawal_score' => ['nullable', 'integer', 'min:0', 'max:67'],
            'chief_complaint' => ['nullable', 'string', 'max:1000'],
            'clinical_findings' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $doctorSvc->recordSectionR($request->user(), $intake, $data);

        return response()->json([
            'ok' => true,
            'id' => (int) $updated->id,
            'intake_stage' => (string) $updated->intake_stage,
            'doctor_clearance_status' => (string) ($updated->doctor_clearance_status ?? ''),
            'message' => "Section R Medical Clearance saved for {$updated->intake_ref}.",
        ]);
    }
}
