<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\Client;
use App\Models\ClinicalLabRecord;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\OpdConsultation;
use App\Models\Prescription;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Models\TherapySession;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\InventoryService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClinicalController extends Controller
{
    public function doctor(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();
        $requestedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($requestedCentreId !== null) {
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            $centreId = (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true))
                ? (int) $sessionCentre
                : $clinicalCentreIds[0];
        }

        $pushedOpdVisits = OpdConsultation::query()
            ->with(['client.primaryGuardian', 'client.latestAssessment', 'centre'])
            ->where('centre_id', $centreId)
            ->where('requires_doctor_review', true)
            ->whereNotIn('consultation_status', ['waiting_payment', 'converted_to_admission'])
            ->orderByRaw('CASE WHEN doctor_reviewed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('pushed_to_doctor_at')
            ->get();

        $pendingResidentialIntakes = AdmissionIntake::query()
            ->with(['client.primaryGuardian', 'client.latestAssessment', 'centre'])
            ->where('centre_id', $centreId)
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ])
            ->orderByDesc('emergency_flag')
            ->orderByDesc('arrival_at')
            ->get();

        $activeAdmissions = Admission::query()
            ->with(['client.latestAssessment', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $selectedOpdVisit = null;
        $selectedClient = null;
        $clientRelations = ['medicalConsultations.doctor', 'labRecords', 'prescriptions', 'nursingVitals', 'primaryGuardian', 'latestAssessment'];

        if ($request->filled('opd_id')) {
            $selectedOpdVisit = OpdConsultation::with('client')->findOrFail((int) $request->input('opd_id'));
            $authz->assertClinicalCentreScope($user, (int) $selectedOpdVisit->centre_id);
            $selectedClient = Client::with($clientRelations)
                ->findOrFail($selectedOpdVisit->client_id);
        } elseif ($request->filled('client_id')) {
            $selectedClient = Client::with($clientRelations)
                ->findOrFail((int) $request->input('client_id'));
            $cCentre = $selectedClient->currentCentreId();
            $authz->assertClinicalCentreScope($user, $cCentre);
        } elseif ($pushedOpdVisits->whereNull('doctor_reviewed_at')->isNotEmpty()) {
            $selectedOpdVisit = $pushedOpdVisits->whereNull('doctor_reviewed_at')->first();
            $selectedClient = Client::with($clientRelations)
                ->find($selectedOpdVisit->client_id);
        } elseif ($activeAdmissions->isNotEmpty()) {
            $selectedClient = Client::with($clientRelations)
                ->find($activeAdmissions->first()->client_id);
        }

        $selectedAdmission = $selectedClient
            ? ($selectedClient->activeAdmission ?? $selectedClient->latestAdmission)
            : null;

        $linkedOpd = $selectedOpdVisit ?? ($selectedAdmission?->opd_consultation_id ? OpdConsultation::find($selectedAdmission->opd_consultation_id) : null);
        $orderedCodes = $linkedOpd?->followup_tests_ordered ?? [];
        $doneLabTypes = $selectedClient ? $selectedClient->labRecords->pluck('test_type')->all() : [];
        $pendingOrderedLabs = collect($orderedCodes)->reject(fn ($code) => in_array($code, $doneLabTypes, true))->values();

        $labTests = SystemLookup::forGroup('screening_test');
        $pharmacyItems = InventoryItem::query()
            ->where('centre_id', $centreId)
            ->where('store_category', 'pharmacy_medical')
            ->where('is_active', true)
            ->orderBy('item_name')
            ->get();

        $chargeableTariffs = ServiceTariff::query()
            ->where('is_active', true)
            ->whereIn('category', ['lab_screening', 'medication'])
            ->get();

        return view('clinical.doctor', compact(
            'accessibleCentres',
            'centreId',
            'pushedOpdVisits',
            'pendingResidentialIntakes',
            'activeAdmissions',
            'selectedOpdVisit',
            'selectedClient',
            'selectedAdmission',
            'pendingOrderedLabs',
            'labTests',
            'pharmacyItems',
            'chargeableTariffs',
        ));
    }

    public function reviewOpd(Request $request, OpdConsultation $consultation, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);
        $authz->assertClinicalCentreScope($user, (int) $consultation->centre_id);

        $data = $request->validate([
            'chief_complaint' => ['required', 'string'],
            'clinical_findings' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_plan' => ['nullable', 'string'],
            'doctor_clearance_notes' => ['required', 'string'],
            'outcome' => ['required', 'in:ready_to_admit,outpatient_done'],
        ]);

        MedicalConsultation::create([
            'centre_id' => $consultation->centre_id,
            'opd_consultation_id' => $consultation->id,
            'client_id' => $consultation->client_id,
            'doctor_id' => $user->id,
            'consulted_at' => now(),
            'chief_complaint' => $data['chief_complaint'],
            'clinical_findings' => $data['clinical_findings'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'treatment_plan' => $data['treatment_plan'] ?? null,
            'parent_safe_note' => $data['doctor_clearance_notes'],
        ]);

        $consultation->update([
            'doctor_reviewed_at' => now(),
            'doctor_reviewed_by' => $user->id,
            'doctor_clearance_notes' => $data['doctor_clearance_notes'],
            'attending_user_id' => $user->id,
            'consultation_status' => 'completed',
        ]);

        AlertService::notifyLeadershipAndCentreHead(
            (int) $consultation->centre_id,
            'info',
            'doctor_opd_cleared',
            "Doctor Reviewed: {$consultation->visit_no}",
            "{$consultation->client->full_name} cleared by Dr. {$user->name}: {$data['doctor_clearance_notes']}",
            route('reception.index')
        );

        AuditLogger::record('clinical.opd_reviewed', $consultation, (int) $consultation->centre_id, null, [
            'consultation_id' => $consultation->id,
            'reviewed' => true,
        ]);

        return back()->with('success', "Doctor assessment completed for {$consultation->visit_no}.");
    }

    public function storeConsultation(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without:opd_consultation_id', 'integer', 'exists:admissions,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'chief_complaint' => ['required', 'string'],
            'clinical_findings' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_plan' => ['nullable', 'string'],
            'hospital_referral_name' => ['nullable', 'string', 'max:191'],
            'parent_safe_note' => ['nullable', 'string'],
        ]);

        $admission = ! empty($data['admission_id']) ? Admission::findOrFail((int) $data['admission_id']) : null;
        $opd = ! empty($data['opd_consultation_id']) ? OpdConsultation::findOrFail((int) $data['opd_consultation_id']) : null;
        $centreId = (int) ($admission?->centre_id ?? $opd->centre_id);
        $clientId = (int) ($admission?->client_id ?? $opd->client_id);
        $authz->assertClinicalCentreScope($user, $centreId);

        $consult = MedicalConsultation::create([
            'centre_id' => $centreId,
            'admission_id' => $admission?->id,
            'opd_consultation_id' => $opd?->id,
            'client_id' => $clientId,
            'doctor_id' => $user->id,
            'consulted_at' => now(),
            'chief_complaint' => $data['chief_complaint'],
            'clinical_findings' => $data['clinical_findings'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'treatment_plan' => $data['treatment_plan'] ?? null,
            'hospital_referral_name' => $data['hospital_referral_name'] ?? null,
            'parent_safe_note' => $data['parent_safe_note'] ?? null,
        ]);

        AuditLogger::record('clinical.consultation_created', $consult, $centreId, null, [
            'client_id' => $clientId,
            'consultation_id' => $consult->id,
            'has_diagnosis' => filled($consult->diagnosis),
        ]);

        return back()->with('success', 'Doctor consultation recorded cleanly.');
    }

    public function storeLabRecord(Request $request, CentreScopeService $scope, BillingService $billing, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without:opd_consultation_id', 'integer', 'exists:admissions,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'test_type' => ['required', 'string', 'max:60'],
            'facility_name' => ['nullable', 'string', 'max:191'],
            'tested_at' => ['required', 'date'],
            'result_summary' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'post_charge_tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
        ]);

        $admission = ! empty($data['admission_id']) ? Admission::with('client')->findOrFail((int) $data['admission_id']) : null;
        $opd = ! empty($data['opd_consultation_id']) ? OpdConsultation::with('client')->findOrFail((int) $data['opd_consultation_id']) : null;
        $centreId = (int) ($admission?->centre_id ?? $opd->centre_id);
        $client = $admission?->client ?? $opd->client;
        $authz->assertClinicalCentreScope($user, $centreId);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('labs', 'local')
            : null;

        $lab = ClinicalLabRecord::create([
            'centre_id' => $centreId,
            'admission_id' => $admission?->id,
            'client_id' => $client->id,
            'test_type' => $data['test_type'],
            'facility_name' => $data['facility_name'] ?? 'Partner Hospital',
            'tested_at' => $data['tested_at'],
            'result_summary' => $data['result_summary'],
            'attachment_path' => $path,
            'is_confidential' => true,
            'uploaded_by' => $user->id,
        ]);

        if (! empty($data['post_charge_tariff_id'])) {
            $tariff = ServiceTariff::with('centreOverrides')->findOrFail((int) $data['post_charge_tariff_id']);
            $billing->postBillItem(
                $client,
                $centreId,
                "{$tariff->name} (Ordered by {$user->name})",
                1,
                $tariff->priceForCentre($centreId),
                'lab_order',
                $lab->id,
                $tariff
            );
        }

        AuditLogger::record('clinical.lab_uploaded', $lab, $centreId, null, [
            'client_id' => $client->id,
            'lab_record_id' => $lab->id,
            'is_confidential' => (bool) $lab->is_confidential,
        ]);

        return back()->with('success', 'Lab screening record saved.');
    }

    public function storePrescription(Request $request, CentreScopeService $scope, BillingService $billing, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'drug_name' => ['required', 'string', 'max:191'],
            'dosage' => ['required', 'string', 'max:80'],
            'qty_per_dose' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'route' => ['required', 'string', 'max:40'],
            'freq_morning' => ['nullable', 'boolean'],
            'freq_noon' => ['nullable', 'boolean'],
            'freq_evening' => ['nullable', 'boolean'],
            'freq_night' => ['nullable', 'boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'instructions' => ['nullable', 'string', 'max:255'],
            'post_charge_tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
            'interaction_acknowledge' => ['nullable', 'boolean'],
        ]);

        if (! $request->boolean('freq_morning') && ! $request->boolean('freq_noon') && ! $request->boolean('freq_evening') && ! $request->boolean('freq_night')) {
            return back()->withInput()->withErrors(['freq_morning' => 'Select at least one medication administration time slot.']);
        }

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $authz->assertClinicalCentreScope($user, (int) $admission->centre_id);

        if (! empty($data['inventory_item_id'])) {
            $invItem = InventoryItem::findOrFail((int) $data['inventory_item_id']);
            abort_unless($invItem->store_category === 'pharmacy_medical', 422, 'Prescription item must belong to Pharmacy/Medical store.');
            if ($invItem->centre_id !== null) {
                abort_unless((int) $invItem->centre_id === (int) $admission->centre_id, 403, 'Pharmacy item does not belong to this centre.');
            }
        }

        $safetyWarnings = $this->prescriptionSafetyWarnings($admission->client, (string) $data['drug_name'], $admission->id);
        if ($safetyWarnings !== [] && ! $request->boolean('interaction_acknowledge')) {
            return back()->withInput()->withErrors([
                'interaction_acknowledge' => __('shms.interaction_warning_title').': '.implode(' ', $safetyWarnings).' '.__('shms.interaction_acknowledge'),
            ]);
        }

        $rx = Prescription::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'doctor_id' => $user->id,
            'inventory_item_id' => $data['inventory_item_id'] ?? null,
            'drug_name' => $data['drug_name'],
            'dosage' => $data['dosage'],
            'qty_per_dose' => (float) ($data['qty_per_dose'] ?? 1),
            'route' => $data['route'],
            'freq_morning' => $request->boolean('freq_morning'),
            'freq_noon' => $request->boolean('freq_noon'),
            'freq_evening' => $request->boolean('freq_evening'),
            'freq_night' => $request->boolean('freq_night'),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'instructions' => $data['instructions'] ?? null,
            'status' => 'active',
        ]);

        if (! empty($data['post_charge_tariff_id'])) {
            $tariff = ServiceTariff::with('centreOverrides')->findOrFail((int) $data['post_charge_tariff_id']);
            $billing->postBillItem(
                $admission->client,
                (int) $admission->centre_id,
                "{$rx->drug_name} ({$rx->dosage}) — Rx by {$user->name}",
                1,
                $tariff->priceForCentre((int) $admission->centre_id),
                'prescription',
                $rx->id,
                $tariff
            );
        }

        AuditLogger::record('clinical.prescription_created', $rx, (int) $admission->centre_id, null, [
            'client_id' => $admission->client_id,
            'prescription_id' => $rx->id,
        ]);

        return back()->with('success', "Prescription '{$rx->drug_name}' activated and sent to Nurse MAR Queue.");
    }

    public function discontinuePrescription(Request $request, Prescription $prescription, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);
        $authz->assertClinicalCentreScope($user, (int) $prescription->centre_id);

        $prescription->update(['status' => 'discontinued']);
        AuditLogger::record('clinical.prescription_discontinued', $prescription, (int) $prescription->centre_id);

        return back()->with('success', 'Prescription discontinued.');
    }

    public function nurse(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();
        $requestedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($requestedCentreId !== null) {
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            $centreId = (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true))
                ? (int) $sessionCentre
                : $clinicalCentreIds[0];
        }
        $date = $request->input('date', today()->toDateString());
        $slot = in_array($request->input('slot'), ['morning', 'noon', 'evening', 'night'], true)
            ? $request->input('slot')
            : 'morning';

        $slotColumn = "freq_{$slot}";

        $duePrescriptions = Prescription::query()
            ->with(['client', 'admission.bed', 'doctor'])
            ->where('centre_id', $centreId)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->where($slotColumn, true)
            ->orderBy('id')
            ->get();

        $administered = MedicationAdministration::query()
            ->where('centre_id', $centreId)
            ->whereDate('scheduled_date', $date)
            ->where('slot', $slot)
            ->get()
            ->keyBy('prescription_id');

        $activeAdmissions = Admission::query()
            ->with('client')
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->get();

        $triageOpdVisits = OpdConsultation::query()
            ->with(['client', 'nursingVitals'])
            ->where('centre_id', $centreId)
            ->whereIn('consultation_status', ['triage_ready', 'in_consultation', 'completed'])
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $pendingResidentialIntakes = AdmissionIntake::query()
            ->with(['client', 'centre'])
            ->where('centre_id', $centreId)
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ])
            ->orderByDesc('emergency_flag')
            ->orderByDesc('arrival_at')
            ->get();

        $recentVitals = NursingVital::query()
            ->with(['client', 'nurse'])
            ->where('centre_id', $centreId)
            ->orderByDesc('recorded_at')
            ->limit(12)
            ->get();

        $lowStockPharmacy = InventoryItem::query()
            ->where('centre_id', $centreId)
            ->where('store_category', 'pharmacy_medical')
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('item_name')
            ->limit(6)
            ->get();

        $expiringPharmacy = InventoryBatch::query()
            ->with('item')
            ->where('centre_id', $centreId)
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->orderBy('expiry_date')
            ->limit(6)
            ->get();

        return view('clinical.nurse', compact(
            'accessibleCentres',
            'centreId',
            'date',
            'slot',
            'duePrescriptions',
            'administered',
            'activeAdmissions',
            'triageOpdVisits',
            'pendingResidentialIntakes',
            'recentVitals',
            'lowStockPharmacy',
            'expiringPharmacy',
        ));
    }

    public function storeMar(Request $request, CentreScopeService $scope, InventoryService $invSvc, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $data = $request->validate([
            'prescription_id' => ['required', 'integer', 'exists:prescriptions,id'],
            'scheduled_date' => ['required', 'date'],
            'slot' => ['required', 'in:morning,noon,evening,night'],
            'status' => ['required', 'in:given,refused,held,missed'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $rx = Prescription::with(['client', 'inventoryItem'])->findOrFail((int) $data['prescription_id']);
        $authz->assertClinicalCentreScope($user, (int) $rx->centre_id);

        $mar = DB::transaction(function () use ($rx, $data, $user, $invSvc) {
            $existing = MedicationAdministration::query()
                ->where('prescription_id', $rx->id)
                ->whereDate('scheduled_date', $data['scheduled_date'])
                ->where('slot', $data['slot'])
                ->first();

            $deducted = (bool) ($existing?->stock_deducted ?? false);
            if ($data['status'] === 'given' && $rx->inventoryItem && ! $deducted) {
                $invSvc->recordMovement(
                    $rx->inventoryItem,
                    'clinical_issue_out',
                    (float) ($rx->qty_per_dose ?: 1),
                    null,
                    null,
                    null,
                    null,
                    null,
                    "MAR {$data['slot']} ({$rx->client->client_code})"
                );
                $deducted = true;
            }

            if ($existing) {
                $existing->update([
                    'status' => $data['status'],
                    'stock_deducted' => $deducted,
                    'administered_at' => now(),
                    'nurse_id' => $user->id,
                    'note' => $data['note'] ?? null,
                ]);

                return $existing;
            }

            return MedicationAdministration::create([
                'prescription_id' => $rx->id,
                'admission_id' => $rx->admission_id,
                'client_id' => $rx->client_id,
                'centre_id' => $rx->centre_id,
                'scheduled_date' => $data['scheduled_date'],
                'slot' => $data['slot'],
                'status' => $data['status'],
                'stock_deducted' => $deducted,
                'administered_at' => now(),
                'nurse_id' => $user->id,
                'note' => $data['note'] ?? null,
            ]);
        });

        AuditLogger::record('clinical.mar_recorded', $mar, (int) $rx->centre_id, null, [
            'client_id' => $rx->client_id,
            'prescription_id' => $rx->id,
            'slot' => $data['slot'],
            'status' => $data['status'],
        ]);

        return back()->with('success', "MAR updated: {$rx->drug_name} marked as {$data['status']}.");
    }

    public function storeVitals(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without:opd_consultation_id', 'integer', 'exists:admissions,id'],
            'opd_consultation_id' => ['nullable', 'required_without:admission_id', 'integer', 'exists:opd_consultations,id'],
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:260'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:160'],
            'pulse' => ['nullable', 'integer', 'min:30', 'max:220'],
            'temp_c' => ['nullable', 'numeric', 'min:33', 'max:43'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'withdrawal_score' => ['nullable', 'integer', 'min:0', 'max:40'],
            'nursing_note' => ['nullable', 'string'],
        ]);

        $admission = ! empty($data['admission_id']) ? Admission::findOrFail((int) $data['admission_id']) : null;
        $opd = ! empty($data['opd_consultation_id']) ? OpdConsultation::findOrFail((int) $data['opd_consultation_id']) : null;

        $centreId = (int) ($admission?->centre_id ?? $opd->centre_id);
        $clientId = (int) ($admission?->client_id ?? $opd->client_id);
        $authz->assertClinicalCentreScope($user, $centreId);

        $vital = NursingVital::create([
            'centre_id' => $centreId,
            'admission_id' => $admission?->id,
            'opd_consultation_id' => $opd?->id,
            'client_id' => $clientId,
            'nurse_id' => $user->id,
            'recorded_at' => now(),
            'bp_systolic' => $data['bp_systolic'] ?? null,
            'bp_diastolic' => $data['bp_diastolic'] ?? null,
            'pulse' => $data['pulse'] ?? null,
            'temp_c' => $data['temp_c'] ?? null,
            'weight_kg' => $data['weight_kg'] ?? null,
            'withdrawal_score' => $data['withdrawal_score'] ?? null,
            'nursing_note' => $data['nursing_note'] ?? null,
        ]);

        AuditLogger::record($opd && ! $admission ? 'clinical.opd_triage_vitals' : 'clinical.vitals_recorded', $vital, $centreId);

        return back()->with('success', 'Client vitals recorded cleanly.');
    }

    public function psychologist(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->canAccessPsychologyOrCounselling($user), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();
        $requestedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($requestedCentreId !== null) {
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            $centreId = (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true))
                ? (int) $sessionCentre
                : $clinicalCentreIds[0];
        }

        $activeAdmissions = Admission::query()
            ->with(['client.latestAssessment', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $selectedClient = null;
        $clientRelations = ['therapySessions.psychologist', 'latestAssessment'];
        if ($request->filled('client_id')) {
            $selectedClient = Client::with($clientRelations)->findOrFail((int) $request->input('client_id'));
            $cCentre = $selectedClient->currentCentreId();
            $authz->assertClinicalCentreScope($user, $cCentre);
        } elseif ($activeAdmissions->isNotEmpty()) {
            $selectedClient = Client::with($clientRelations)->find($activeAdmissions->first()->client_id);
        }

        $canConfidential = $authz->canViewConfidentialPsychNotes($user);
        $isCounsellor = ! $canConfidential && ! $authz->hasPermission($user, 'clinical.psychology');

        if ($selectedClient && ! $canConfidential) {
            $selectedClient->therapySessions->each(function ($session) {
                $session->confidential_clinical_notes = null;
            });
        } elseif ($selectedClient && $canConfidential && $selectedClient->therapySessions->isNotEmpty()) {
            AuditLogger::record('clinical.confidential_notes_viewed', $selectedClient, $centreId, null, [
                'client_id' => $selectedClient->id,
                'source' => 'psychology_workspace',
            ]);
        }

        $selectedAdmission = $selectedClient
            ? ($selectedClient->activeAdmission ?? $selectedClient->latestAdmission)
            : null;

        return view('clinical.psychologist', compact(
            'accessibleCentres',
            'centreId',
            'activeAdmissions',
            'selectedClient',
            'selectedAdmission',
            'canConfidential',
            'isCounsellor',
        ));
    }

    public function storeTherapy(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canAccessPsychologyOrCounselling($user), 403);

        $canConfidential = $authz->canViewConfidentialPsychNotes($user);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'session_date' => ['required', 'date'],
            'mode' => ['required', 'in:individual,group,family'],
            'mood_state' => ['required', 'string', 'max:60'],
            'relapse_risk' => ['required', 'in:low,medium,high'],
            'progress_score' => ['required', 'integer', 'min:1', 'max:5'],
            'triggers_noted' => ['nullable', 'string', 'max:255'],
            'confidential_clinical_notes' => $canConfidential ? ['required', 'string'] : ['nullable', 'string'],
            'parent_safe_summary' => ['required', 'string'],
            'next_goal' => ['nullable', 'string', 'max:255'],
        ]);

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $authz->assertClinicalCentreScope($user, (int) $admission->centre_id);

        // Phase 2A Confidentiality Boundary: Only users with explicit clinical.confidential may author
        // confidential psychotherapy notes. Counsellors save non-confidential sessions cleanly.
        $confidentialNotes = $canConfidential ? (string) ($data['confidential_clinical_notes'] ?? '') : '';

        $session = TherapySession::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'psychologist_id' => $user->id,
            'session_date' => $data['session_date'],
            'mode' => $data['mode'],
            'mood_state' => $data['mood_state'],
            'relapse_risk' => $data['relapse_risk'],
            'progress_score' => (int) $data['progress_score'],
            'triggers_noted' => $data['triggers_noted'] ?? null,
            'confidential_clinical_notes' => $confidentialNotes,
            'parent_safe_summary' => $data['parent_safe_summary'],
            'next_goal' => $data['next_goal'] ?? null,
        ]);

        if ($session->relapse_risk === 'high') {
            AlertService::notifyCentreByPermissions(
                (int) $admission->centre_id,
                ['clinical.doctor', 'clinical.psychology', 'clinical.counselling'],
                'warning',
                'high_relapse_risk',
                "High Relapse Risk Flag: {$admission->client->client_code}",
                "Clinician flagged High Relapse Risk on {$session->session_date->format('Y-m-d')}. Clinical follow-up recommended.",
                route('clients.show', ['client' => $admission->client_id, 'tab' => 'psychology'])
            );
        }

        AuditLogger::record('clinical.therapy_logged', $session, (int) $admission->centre_id, null, [
            'client_id' => $admission->client_id,
            'session_id' => $session->id,
            'mode' => $session->mode,
        ]);

        return back()->with('success', 'Counseling session saved with separated confidential & parent-safe summaries.');
    }

    /**
     * Lightweight clinical safety checks before a prescription is activated.
     *
     * @return array<int, string>
     */
    private function prescriptionSafetyWarnings(Client $client, string $drugName, int $admissionId): array
    {
        $warnings = [];
        $drug = strtolower(trim($drugName));

        foreach (preg_split('/[,;\/]+/', (string) $client->allergies) ?: [] as $allergen) {
            $allergen = strtolower(trim($allergen));
            if (strlen($allergen) >= 3 && str_contains($drug, $allergen)) {
                $warnings[] = __('shms.allergy_conflict', ['drug' => $drugName, 'allergy' => $allergen]);
            }
        }

        $activeNames = Prescription::query()
            ->where('admission_id', $admissionId)
            ->where('status', 'active')
            ->pluck('drug_name')
            ->map(fn ($name) => strtolower((string) $name))
            ->all();

        $interactionPairs = [
            [['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], ['diazepam', 'lorazepam', 'clonazepam', 'alprazolam', 'phenobarbital', 'carbamazepine', 'zolpidem'], 'opioid + sedative (CNS depression)'],
            [['naltrexone'], ['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], 'naltrexone + opioid (precipitated withdrawal)'],
            [['phenelzine', 'tranylcypromine', 'selegiline', 'isocarboxazid'], ['fluoxetine', 'sertraline', 'paroxetine', 'citalopram', 'escitalopram', 'fluvoxamine'], 'MAOI + SSRI (serotonin syndrome)'],
            [['warfarin'], ['ibuprofen', 'diclofenac', 'aspirin', 'naproxen'], 'warfarin + NSAID (bleeding risk)'],
        ];

        foreach ($interactionPairs as [$groupA, $groupB, $label]) {
            $drugInA = collect($groupA)->contains(fn ($k) => str_contains($drug, $k));
            $drugInB = collect($groupB)->contains(fn ($k) => str_contains($drug, $k));
            if (! $drugInA && ! $drugInB) {
                continue;
            }
            foreach ($activeNames as $existing) {
                $existingUpper = strtoupper($existing);
                if ($drugInA && collect($groupB)->contains(fn ($k) => str_contains($existing, $k))) {
                    $warnings[] = __('shms.interaction_warning_body', ['new' => $drugName, 'existing' => $existingUpper])." ({$label})";
                } elseif ($drugInB && collect($groupA)->contains(fn ($k) => str_contains($existing, $k))) {
                    $warnings[] = __('shms.interaction_warning_body', ['new' => $drugName, 'existing' => $existingUpper])." ({$label})";
                }
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * Stage 4A: Clinical Team (Nurse / Psychologist / Counsellor / Doctor) intake assessment & emergency acknowledgement.
     */
    public function assessIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'withdrawal_risk_level' => ['nullable', 'in:low,moderate,high,severe'],
            'suicide_risk_level' => ['nullable', 'in:none,monitor,high_urgent,incomplete'],
            'clinical_recommendation' => ['required', 'string', 'max:64'],
            'clinical_impression' => ['nullable', 'string', 'max:1000'],
            'emergency_action_status' => ['nullable', 'in:stabilized,external_referral,escalated'],
        ]);

        $svc->recordClinicalAssessment($request->user(), $intake, $data);

        return back()->with('success', "Clinical assessment recorded for {$intake->intake_ref}.");
    }

    /**
     * Stage 4B: SOLE DOCTOR AUTHORITY for Section R Medical Clearance.
     */
    public function doctorClearIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'clearance_status' => ['required', 'in:cleared,detox_supervision,special_observation,hospital_referral,further_assessment'],
            'clearance_summary' => ['required', 'string', 'max:1000'],
        ]);

        $svc->recordDoctorClearance($request->user(), $intake, $data['clearance_status'], $data['clearance_summary']);

        return back()->with('success', "Doctor Section R medical clearance recorded for {$intake->intake_ref}.");
    }
}
