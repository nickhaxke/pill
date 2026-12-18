<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BillAdjustment;
use App\Models\Client;
use App\Models\ClientGuardian;
use App\Models\ClientInvoice;
use App\Models\Inquiry;
use App\Models\OpdConsultation;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReceptionController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $queueSearch = trim((string) $request->input('q', ''));
        $queueStage = (string) $request->input('stage', 'all');

        $queueDateFrom = trim((string) $request->input('date_from', ''));
        $queueDateTo = trim((string) $request->input('date_to', ''));

        $consultations = OpdConsultation::query()
            ->with(['client.primaryGuardian', 'client.latestAssessment', 'centre', 'doctorReviewer', 'nursingVitals'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($queueStage !== 'all', fn ($q) => $q->where('consultation_status', $queueStage))
            ->when($queueDateFrom !== '' && strtotime($queueDateFrom) !== false, fn ($q) => $q->whereDate('visit_date', '>=', $queueDateFrom))
            ->when($queueDateTo !== '' && strtotime($queueDateTo) !== false, fn ($q) => $q->whereDate('visit_date', '<=', $queueDateTo))
            ->when($queueSearch !== '', function ($q) use ($queueSearch) {
                $q->where(function ($sub) use ($queueSearch) {
                    $sub->where('visit_no', 'like', "%{$queueSearch}%")
                        ->orWhereHas('client', function ($cq) use ($queueSearch) {
                            $cq->where('full_name', 'like', "%{$queueSearch}%")
                                ->orWhere('alias_name', 'like', "%{$queueSearch}%")
                                ->orWhere('client_code', 'like', "%{$queueSearch}%")
                                ->orWhere('phone', 'like', "%{$queueSearch}%");
                        });
                });
            })
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $inquiries = Inquiry::query()
            ->with(['centre', 'handler'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest()
            ->limit(30)
            ->get();

        $selectedInquiry = null;
        if ($request->filled('inquiry_id')) {
            $selectedInquiry = Inquiry::whereIn('centre_id', $scopedCentreIds)->find((int) $request->input('inquiry_id'));
        }

        $returningClients = Client::query()
            ->with('primaryGuardian')
            ->whereDoesntHave('admissions', fn ($q) => $q->where('admission_status', 'active'))
            ->where(function ($q) use ($scopedCentreIds) {
                $q->whereHas('admissions', fn ($a) => $a->whereIn('centre_id', $scopedCentreIds))
                    ->orWhereHas('opdConsultations', fn ($o) => $o->whereIn('centre_id', $scopedCentreIds));
            })
            ->orderBy('full_name')
            ->limit(100)
            ->get();

        $stats = [
            'waiting_payment' => OpdConsultation::whereIn('centre_id', $scopedCentreIds)->where('consultation_status', 'waiting_payment')->count(),
            'triage_ready' => OpdConsultation::whereIn('centre_id', $scopedCentreIds)->where('consultation_status', 'triage_ready')->count(),
            'in_consultation' => OpdConsultation::whereIn('centre_id', $scopedCentreIds)->where('consultation_status', 'in_consultation')->count(),
            'ready_to_admit' => OpdConsultation::whereIn('centre_id', $scopedCentreIds)->where('consultation_status', 'completed')->count(),
            'new_inquiries' => Inquiry::whereIn('centre_id', $scopedCentreIds)->where('status', 'new')->count(),
        ];

        $allTests = SystemLookup::forGroup('screening_test');
        $sameDayTests = $allTests->filter(fn ($t) => ($t->meta['timing'] ?? 'same_day') === 'same_day')->values();
        $followUpTests = $allTests->filter(fn ($t) => ($t->meta['timing'] ?? '') === 'follow_up')->values();

        $defaultTab = ($selectedInquiry || session()->has('errors')) ? 'intake' : 'queue';
        $requestedTab = $request->input('tab', session('active_tab', $defaultTab));
        $tab = in_array($requestedTab, ['intake', 'queue', 'inquiries'], true)
            ? $requestedTab
            : 'queue';

        $lookups = [
            'regions' => SystemLookup::forGroup('region'),
            'tribes' => SystemLookup::forGroup('tribe'),
            'substances' => SystemLookup::forGroup('substance')->reject(fn ($s) => $s->code === 'polydrug')->values(),
            'substance_routes' => SystemLookup::forGroup('substance_route'),
            'stay_programs' => SystemLookup::forGroup('stay_program'),
            'relationships' => SystemLookup::forGroup('guardian_relationship'),
            'referral_sources' => SystemLookup::forGroup('referral_source'),
            'legal_statuses' => SystemLookup::forGroup('legal_status'),
            'marital_statuses' => SystemLookup::forGroup('marital_status'),
            'education_levels' => SystemLookup::forGroup('education_level'),
            'occupations' => SystemLookup::forGroup('occupation'),
            'religions' => SystemLookup::forGroup('religion'),
        ];

        $consultTariff = ServiceTariff::with('centreOverrides')->where('code', 'TRF-CON01')->where('is_active', true)->first();
        $centreConsultPrices = $accessibleCentres->mapWithKeys(fn ($c) => [
            $c->id => $consultTariff ? $consultTariff->priceForCentre($c->id) : 50000.0,
        ]);
        $defaultConsultFee = (float) ($centreConsultPrices->first() ?? 50000);
        $defaultMonths = AppSetting::intVal('default_intake_months', 3);
        $enforcePaymentGate = AppSetting::boolVal('enforce_opd_payment_gate', true);

        return view('reception.index', compact(
            'tab',
            'consultations',
            'inquiries',
            'selectedInquiry',
            'returningClients',
            'queueSearch',
            'queueStage',
            'accessibleCentres',
            'stats',
            'sameDayTests',
            'followUpTests',
            'lookups',
            'centreConsultPrices',
            'defaultConsultFee',
            'defaultMonths',
            'enforcePaymentGate',
        ));
    }

    public function storeInquiry(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'caller_name' => ['required', 'string', 'max:191'],
            'caller_phone' => ['required', 'string', 'max:40'],
            'relationship' => ['required', 'string', 'max:80'],
            'client_alias' => ['nullable', 'string', 'max:191'],
            'substance_concern' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $inquiry = Inquiry::create([
            'ref_code' => 'INQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
            'centre_id' => $centreId,
            'caller_name' => $data['caller_name'],
            'caller_phone' => $data['caller_phone'],
            'relationship' => $data['relationship'],
            'client_alias' => $data['client_alias'] ?? null,
            'substance_concern' => $data['substance_concern'],
            'status' => 'new',
            'handled_by' => $user->id,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record('inquiry.created', $inquiry, $centreId, null, [
            'ref_code' => $inquiry->ref_code,
            'caller' => $inquiry->caller_name,
        ]);

        return redirect()
            ->route('reception.index', ['tab' => 'inquiries'])
            ->with('success', "Inquiry {$inquiry->ref_code} logged cleanly.");
    }

    public function closeInquiry(Request $request, Inquiry $inquiry, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);
        $scope->assertCanAccessCentre($user, (int) $inquiry->centre_id);

        $inquiry->update(['status' => 'closed']);
        AuditLogger::record('inquiry.closed', $inquiry, (int) $inquiry->centre_id);

        return redirect()
            ->route('reception.index', ['tab' => 'inquiries'])
            ->with('success', "Inquiry {$inquiry->ref_code} closed.");
    }

    public function storeWalkIn(Request $request, CentreScopeService $scope, BillingService $billingSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);

        $data = $request->validate([
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'client_name' => ['required_without_all:existing_client_id,first_name', 'nullable', 'string', 'max:191'],
            'alias_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['required_without:existing_client_id', 'nullable', 'in:Male,Female'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:80'],
            'district_ward' => ['nullable', 'string', 'max:120'],
            'tribe' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:60'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'education_level' => ['nullable', 'string', 'max:80'],
            'profession' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'physical_disability' => ['nullable', 'string', 'max:191'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'legal_status' => ['nullable', 'string', 'max:80'],
            'criminal_record_flag' => ['nullable', 'boolean'],
            'criminal_record_notes' => ['nullable', 'string', 'max:500'],
            'substance_concern' => ['required_without_all:substances_used,existing_client_id', 'nullable', 'string', 'max:120'],
            'substances_used' => ['required_without_all:substance_concern,existing_client_id', 'nullable', 'array', 'min:1'],
            'substances_used.*' => ['string', 'max:120'],
            'primary_substance_choice' => ['nullable', 'string', 'max:120'],
            'substance_details' => ['nullable', 'array'],
            'secondary_substances' => ['nullable', 'string', 'max:191'],
            'substance_duration' => ['nullable', 'string', 'max:80'],
            'substance_route' => ['nullable', 'string', 'max:60'],
            'substance_frequency' => ['nullable', 'string', 'max:120'],
            'substance_dosage' => ['nullable', 'string', 'max:120'],
            'last_use_date' => ['nullable', 'date'],
            'prior_rehab_history' => ['nullable', 'string'],
            'prior_treatments' => ['nullable', 'array'],
            'prior_treatments.*.year' => ['nullable', 'string', 'max:20'],
            'prior_treatments.*.place' => ['nullable', 'string', 'max:150'],
            'prior_treatments.*.treatment' => ['nullable', 'string', 'max:150'],
            'prior_treatments.*.clean_time' => ['nullable', 'string', 'max:80'],
            'relapse_reason' => ['nullable', 'string'],
            'motivation_notes' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'chronic_conditions' => ['nullable', 'string', 'max:255'],
            'medical_conditions_profile' => ['nullable', 'array'],
            'caller_name' => ['required_without:existing_client_id', 'nullable', 'string', 'max:191'],
            'caller_phone' => ['required_without:existing_client_id', 'nullable', 'string', 'max:40'],
            'kin_alt_phone' => ['nullable', 'string', 'max:40'],
            'relationship' => ['required_without:existing_client_id', 'nullable', 'string', 'max:80'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'kin_street' => ['nullable', 'string', 'max:120'],
            'kin_ward' => ['nullable', 'string', 'max:120'],
            'kin_district' => ['nullable', 'string', 'max:120'],
            'kin_region' => ['nullable', 'string', 'max:120'],
            'has_separate_sponsor' => ['nullable', 'boolean'],
            'sponsor_full_name' => ['nullable', 'string', 'max:191'],
            'sponsor_relationship' => ['nullable', 'string', 'max:80'],
            'sponsor_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_alt_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_email' => ['nullable', 'email', 'max:191'],
            'sponsor_street' => ['nullable', 'string', 'max:120'],
            'sponsor_ward' => ['nullable', 'string', 'max:120'],
            'sponsor_district' => ['nullable', 'string', 'max:120'],
            'sponsor_region' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:191'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
            'consent_signed' => ['nullable', 'boolean'],
            'recommended_program_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'consultation_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'collect_fee_now' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'same_day_tests' => ['nullable', 'array'],
            'followup_tests_ordered' => ['nullable', 'array'],
            'push_to_doctor' => ['nullable', 'boolean'],
            'doctor_push_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:queue,admit_now'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $resolved = ServiceTariff::resolveForCentre('TRF-CON01', $centreId, 50000);
        $consultTariff = $resolved['tariff'];
        $fee = array_key_exists('consultation_fee_amount', $data) && $data['consultation_fee_amount'] !== null
            ? (float) $data['consultation_fee_amount']
            : $resolved['price'];

        $pushRequested = $request->boolean('push_to_doctor');
        $consentSigned = $request->boolean('consent_signed');
        $collectNow = $request->boolean('collect_fee_now');
        $isZeroFee = $fee <= 0;
        $feeCleared = $isZeroFee || $collectNow;
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('clients', 'public') : null;

        $selectedSubstances = array_values(array_unique(array_filter($data['substances_used'] ?? [])));
        $details = $data['substance_details'] ?? [];
        $profile = [];
        $existingClient = ! empty($data['existing_client_id']) ? Client::findOrFail((int) $data['existing_client_id']) : null;

        if (! empty($selectedSubstances)) {
            $primaryChoice = $data['primary_substance_choice'] ?? null;
            $primarySubstance = ($primaryChoice && in_array($primaryChoice, $selectedSubstances, true))
                ? $primaryChoice
                : $selectedSubstances[0];

            foreach ($selectedSubstances as $subName) {
                $det = is_array($details[$subName] ?? null) ? $details[$subName] : [];
                $profile[] = [
                    'name' => $subName,
                    'route' => ($det['route'] ?? null) ?: ($data['substance_route'] ?? null),
                    'duration' => ($det['duration'] ?? null) ?: ($data['substance_duration'] ?? null),
                    'onset_age' => $det['onset_age'] ?? null,
                    'is_primary' => $subName === $primarySubstance,
                ];
            }

            $secondaryList = array_values(array_filter($selectedSubstances, fn ($s) => $s !== $primarySubstance));
            $secondarySubstances = ! empty($secondaryList) ? implode(', ', $secondaryList) : ($data['secondary_substances'] ?? null);
            $primaryDet = is_array($details[$primarySubstance] ?? null) ? $details[$primarySubstance] : [];
            $primaryRoute = ($primaryDet['route'] ?? null) ?: ($data['substance_route'] ?? null);
            $primaryDuration = ($primaryDet['duration'] ?? null) ?: ($data['substance_duration'] ?? null);
            $concernLabel = implode(' + ', $selectedSubstances);
        } else {
            $primarySubstance = $data['substance_concern'] ?? ($existingClient?->primary_substance ?: 'Alcohol');
            $secondarySubstances = $data['secondary_substances'] ?? $existingClient?->secondary_substances;
            $primaryRoute = $data['substance_route'] ?? $existingClient?->substance_route;
            $primaryDuration = $data['substance_duration'] ?? $existingClient?->substance_duration;
            $concernLabel = $secondarySubstances ? "{$primarySubstance} + {$secondarySubstances}" : $primarySubstance;
            $profile = $existingClient?->substance_profile ?: [[
                'name' => $primarySubstance,
                'route' => $primaryRoute,
                'duration' => $primaryDuration,
                'is_primary' => true,
            ]];
        }

        $receiptPayment = null;

        $consultation = DB::transaction(function () use (
            $data,
            $centreId,
            $user,
            $fee,
            $isZeroFee,
            $collectNow,
            $feeCleared,
            $pushRequested,
            $consentSigned,
            $photoPath,
            $consultTariff,
            $billingSvc,
            $existingClient,
            $primarySubstance,
            $secondarySubstances,
            $profile,
            $primaryRoute,
            $primaryDuration,
            $concernLabel,
            &$receiptPayment
        ) {
            $suffix = strtoupper(Str::random(4));

            $callerName = ($data['caller_name'] ?? null) ?: ($existingClient?->primaryGuardian?->full_name ?: ($existingClient?->full_name ?: 'Walk-In'));
            $callerPhone = ($data['caller_phone'] ?? null) ?: ($existingClient?->primaryGuardian?->phone ?: ($existingClient?->phone ?: 'N/A'));
            $callerRelation = ($data['relationship'] ?? null) ?: ($existingClient?->primaryGuardian?->relationship ?: 'Parent / Guardian');

            $nameParts = Client::resolveNameParts(
                $data['first_name'] ?? null,
                $data['middle_name'] ?? null,
                $data['last_name'] ?? null,
                $data['client_name'] ?? $existingClient?->full_name
            );

            $priorRows = collect($data['prior_treatments'] ?? [])
                ->filter(fn ($r) => is_array($r) && (! empty($r['place']) || ! empty($r['year']) || ! empty($r['treatment'])))
                ->values()
                ->all();
            $medProfile = array_filter($data['medical_conditions_profile'] ?? [], fn ($v) => $v !== null && $v !== '');
            $hasSeparateSponsor = ! empty($data['sponsor_full_name']) && ! empty($data['sponsor_phone']);

            $inquiry = ! empty($data['inquiry_id']) ? Inquiry::find((int) $data['inquiry_id']) : null;
            if ($inquiry) {
                $inquiry->update([
                    'status' => 'consulted',
                    'handled_by' => $user->id,
                    'substance_concern' => Str::limit($concernLabel, 115, ''),
                ]);
            } else {
                $inquiry = Inquiry::create([
                    'ref_code' => 'INQ-'.now()->format('Y').'-'.$suffix,
                    'centre_id' => $centreId,
                    'caller_name' => $callerName,
                    'caller_phone' => $callerPhone,
                    'relationship' => $callerRelation,
                    'client_alias' => ($data['alias_name'] ?? null) ?: $nameParts['full_name'],
                    'substance_concern' => Str::limit($concernLabel, 115, ''),
                    'status' => 'consulted',
                    'handled_by' => $user->id,
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            if ($existingClient) {
                $existingClient->update([
                    'first_name' => $nameParts['first_name'] ?: $existingClient->first_name,
                    'middle_name' => $nameParts['middle_name'] ?: $existingClient->middle_name,
                    'last_name' => $nameParts['last_name'] ?: $existingClient->last_name,
                    'alias_name' => ($data['alias_name'] ?? null) ?: $existingClient->alias_name,
                    'phone' => ($data['phone'] ?? null) ?: $existingClient->phone,
                    'secondary_phone' => ($data['secondary_phone'] ?? null) ?: $existingClient->secondary_phone,
                    'email' => ($data['email'] ?? null) ?: $existingClient->email,
                    'national_id' => ($data['national_id'] ?? null) ?: $existingClient->national_id,
                    'photo_path' => $photoPath ?: $existingClient->photo_path,
                    'home_address' => ($data['home_address'] ?? null) ?: $existingClient->home_address,
                    'region' => ($data['region'] ?? null) ?: $existingClient->region,
                    'district_ward' => ($data['district_ward'] ?? null) ?: $existingClient->district_ward,
                    'tribe' => ($data['tribe'] ?? null) ?: $existingClient->tribe,
                    'religion' => ($data['religion'] ?? null) ?: $existingClient->religion,
                    'marital_status' => ($data['marital_status'] ?? null) ?: $existingClient->marital_status,
                    'children_count' => $data['children_count'] ?? $existingClient->children_count,
                    'education_level' => ($data['education_level'] ?? null) ?: $existingClient->education_level,
                    'profession' => ($data['profession'] ?? null) ?: $existingClient->profession,
                    'occupation' => ($data['occupation'] ?? null) ?: $existingClient->occupation,
                    'physical_disability' => ($data['physical_disability'] ?? null) ?: $existingClient->physical_disability,
                    'referral_source' => ($data['referral_source'] ?? null) ?: $existingClient->referral_source,
                    'legal_status' => ($data['legal_status'] ?? null) ?: $existingClient->legal_status,
                    'criminal_record_flag' => ! empty($data['criminal_record_flag']) || $existingClient->criminal_record_flag,
                    'criminal_record_notes' => ($data['criminal_record_notes'] ?? null) ?: $existingClient->criminal_record_notes,
                    'emergency_contact_name' => ($data['emergency_contact_name'] ?? null) ?: $existingClient->emergency_contact_name,
                    'emergency_contact_phone' => ($data['emergency_contact_phone'] ?? null) ?: $existingClient->emergency_contact_phone,
                    'emergency_contact_relation' => ($data['emergency_contact_relation'] ?? null) ?: $existingClient->emergency_contact_relation,
                    'primary_substance' => $primarySubstance,
                    'secondary_substances' => $secondarySubstances,
                    'substance_profile' => $profile,
                    'substance_duration' => $primaryDuration,
                    'substance_route' => $primaryRoute,
                    'substance_frequency' => ($data['substance_frequency'] ?? null) ?: $existingClient->substance_frequency,
                    'substance_dosage' => ($data['substance_dosage'] ?? null) ?: $existingClient->substance_dosage,
                    'last_use_date' => ($data['last_use_date'] ?? null) ?: $existingClient->last_use_date,
                    'prior_rehab_history' => ($data['prior_rehab_history'] ?? null) ?: $existingClient->prior_rehab_history,
                    'prior_treatments' => ! empty($priorRows) ? $priorRows : $existingClient->prior_treatments,
                    'relapse_reason' => ($data['relapse_reason'] ?? null) ?: $existingClient->relapse_reason,
                    'motivation_notes' => ($data['motivation_notes'] ?? null) ?: $existingClient->motivation_notes,
                    'allergies' => ($data['allergies'] ?? null) ?: $existingClient->allergies,
                    'chronic_conditions' => ($data['chronic_conditions'] ?? null) ?: $existingClient->chronic_conditions,
                    'medical_conditions_profile' => ! empty($medProfile) ? $medProfile : $existingClient->medical_conditions_profile,
                    'consent_signed' => $consentSigned || $existingClient->consent_signed,
                ]);
                $client = $existingClient;
            } else {
                $client = Client::create([
                    'client_code' => 'SH-OPD-'.now()->format('Y').'-'.$suffix,
                    'first_name' => $nameParts['first_name'],
                    'middle_name' => $nameParts['middle_name'],
                    'last_name' => $nameParts['last_name'],
                    'full_name' => $nameParts['full_name'],
                    'alias_name' => $data['alias_name'] ?? null,
                    'gender' => $data['gender'],
                    'dob' => $data['dob'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'secondary_phone' => $data['secondary_phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'photo_path' => $photoPath,
                    'home_address' => $data['home_address'] ?? null,
                    'region' => $data['region'] ?? null,
                    'district_ward' => $data['district_ward'] ?? null,
                    'tribe' => $data['tribe'] ?? null,
                    'religion' => $data['religion'] ?? null,
                    'marital_status' => $data['marital_status'] ?? null,
                    'children_count' => $data['children_count'] ?? null,
                    'education_level' => $data['education_level'] ?? null,
                    'profession' => $data['profession'] ?? null,
                    'occupation' => $data['occupation'] ?? null,
                    'physical_disability' => $data['physical_disability'] ?? null,
                    'referral_source' => $data['referral_source'] ?? null,
                    'legal_status' => $data['legal_status'] ?? null,
                    'criminal_record_flag' => ! empty($data['criminal_record_flag']),
                    'criminal_record_notes' => $data['criminal_record_notes'] ?? null,
                    'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                    'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                    'emergency_contact_relation' => $data['emergency_contact_relation'] ?? null,
                    'primary_substance' => $primarySubstance,
                    'secondary_substances' => $secondarySubstances,
                    'substance_profile' => $profile,
                    'substance_duration' => $primaryDuration,
                    'substance_route' => $primaryRoute,
                    'substance_frequency' => $data['substance_frequency'] ?? null,
                    'substance_dosage' => $data['substance_dosage'] ?? null,
                    'last_use_date' => $data['last_use_date'] ?? null,
                    'prior_rehab_history' => $data['prior_rehab_history'] ?? null,
                    'prior_treatments' => ! empty($priorRows) ? $priorRows : null,
                    'relapse_reason' => $data['relapse_reason'] ?? null,
                    'motivation_notes' => $data['motivation_notes'] ?? null,
                    'allergies' => $data['allergies'] ?? null,
                    'chronic_conditions' => $data['chronic_conditions'] ?? null,
                    'medical_conditions_profile' => ! empty($medProfile) ? $medProfile : null,
                    'consent_signed' => $consentSigned,
                    'status' => 'prospect',
                    'created_by' => $user->id,
                ]);
            }

            if (! empty($data['caller_name']) && ! empty($data['caller_phone'])) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'is_primary' => true],
                    [
                        'role_type' => $hasSeparateSponsor ? 'next_of_kin' : 'both',
                        'full_name' => $data['caller_name'],
                        'relationship' => $callerRelation,
                        'phone' => $data['caller_phone'],
                        'alt_phone' => $data['kin_alt_phone'] ?? null,
                        'email' => $data['guardian_email'] ?? null,
                        'street' => $data['kin_street'] ?? null,
                        'ward' => $data['kin_ward'] ?? null,
                        'district' => $data['kin_district'] ?? null,
                        'region' => $data['kin_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => true,
                    ]
                );
            }

            if ($hasSeparateSponsor) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'role_type' => 'sponsor', 'is_primary' => false],
                    [
                        'full_name' => $data['sponsor_full_name'],
                        'relationship' => ($data['sponsor_relationship'] ?? null) ?: 'Sponsor',
                        'phone' => $data['sponsor_phone'],
                        'alt_phone' => $data['sponsor_alt_phone'] ?? null,
                        'email' => $data['sponsor_email'] ?? null,
                        'street' => $data['sponsor_street'] ?? null,
                        'ward' => $data['sponsor_ward'] ?? null,
                        'district' => $data['sponsor_district'] ?? null,
                        'region' => $data['sponsor_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => false,
                    ]
                );
            }

            $initialStage = $feeCleared
                ? ($pushRequested ? 'in_consultation' : 'triage_ready')
                : 'waiting_payment';

            $visit = OpdConsultation::create([
                'visit_no' => 'OPD-'.now()->format('Y').'-'.$suffix,
                'centre_id' => $centreId,
                'client_id' => $client->id,
                'inquiry_id' => $inquiry->id,
                'visit_date' => today()->toDateString(),
                'consultation_status' => $initialStage,
                'billing_clearance_status' => $isZeroFee ? 'waived' : ($collectNow ? 'paid' : 'unpaid'),
                'consultation_fee_amount' => $fee,
                'recommended_program_months' => $data['recommended_program_months'] ?? AppSetting::intVal('default_intake_months', 3),
                'referral_source' => $data['referral_source'] ?? null,
                'requires_doctor_review' => $pushRequested,
                'pushed_to_doctor_at' => ($feeCleared && $pushRequested) ? now() : null,
                'doctor_push_reason' => $data['doctor_push_reason'] ?? null,
                'same_day_tests' => array_filter($data['same_day_tests'] ?? [], fn ($v) => $v !== null && $v !== ''),
                'followup_tests_ordered' => array_values(array_filter($data['followup_tests_ordered'] ?? [])),
                'triage_notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            if ($fee > 0) {
                $item = $billingSvc->postBillItem(
                    $client,
                    $centreId,
                    $consultTariff?->name ?? 'OPD Consultation & Rehab Assessment',
                    1,
                    $fee,
                    'opd_consultation',
                    $visit->id,
                    $consultTariff
                );

                if ($collectNow) {
                    $receiptPayment = $billingSvc->recordPayment(
                        $client,
                        $centreId,
                        $fee,
                        $data['payment_method'] ?? 'cash',
                        $callerName,
                        $item->invoice,
                        $data['payment_reference'] ?? null
                    );
                }
            }

            AuditLogger::record('opd.created', $visit, $centreId, null, [
                'visit_no' => $visit->visit_no,
                'consultation_fee' => $fee,
                'paid_now' => $collectNow,
                'pushed_to_doctor' => $pushRequested,
            ]);

            return $visit;
        });

        if ($feeCleared && $pushRequested) {
            AlertService::notifyCentreDoctors(
                $centreId,
                "Intake Pushed to Doctor: {$consultation->visit_no}",
                "{$consultation->client->full_name} — ".($consultation->doctor_push_reason ?: 'Clinical evaluation requested at Mapokezi.'),
                route('clinical.doctor', ['centre_id' => $centreId, 'opd_id' => $consultation->id])
            );
        }

        if (($data['submit_action'] ?? 'queue') === 'admit_now') {
            $redirect = redirect()
                ->route('admissions.create', ['opd_id' => $consultation->id])
                ->with('success', "Intake {$consultation->visit_no} registered. Complete room/bed assignment below.");
            if ($receiptPayment) {
                $redirect->with('receipt_payment_id', $receiptPayment->id);
            }

            return $redirect;
        }

        $redirect = redirect()
            ->route('reception.index')
            ->with('active_tab', 'queue')
            ->with('success', "Intake {$consultation->visit_no} registered cleanly.");
        if ($receiptPayment) {
            $redirect->with('receipt_payment_id', $receiptPayment->id);
        }

        return $redirect;
    }

    public function updateConsultationStatus(
        Request $request,
        OpdConsultation $consultation,
        CentreScopeService $scope,
        BillingService $billingSvc
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);
        $scope->assertCanAccessCentre($user, (int) $consultation->centre_id);

        $data = $request->validate([
            'action' => ['required', 'in:mark_paid,waive_fee,push_to_doctor,advance_stage'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'triage_notes' => ['nullable', 'string'],
            'doctor_push_reason' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $consultation->only(['consultation_status', 'billing_clearance_status', 'requires_doctor_review']);
        $enforceGate = AppSetting::boolVal('enforce_opd_payment_gate', true);

        if ($data['action'] === 'mark_paid') {
            $fee = (float) $consultation->consultation_fee_amount;
            $payment = null;
            if ($fee > 0 && $consultation->billing_clearance_status === 'unpaid') {
                $invoice = ClientInvoice::query()
                    ->where('client_id', $consultation->client_id)
                    ->whereIn('status', ['draft', 'issued', 'partial'])
                    ->latest('id')
                    ->first();

                if (! $invoice) {
                    $invoice = $billingSvc->postBillItem(
                        $consultation->client,
                        (int) $consultation->centre_id,
                        'OPD Consultation Fee',
                        1,
                        $fee,
                        'opd_consultation',
                        $consultation->id
                    )->invoice;
                }

                $payer = $consultation->client->primaryGuardian?->full_name ?? $consultation->client->full_name;
                $payment = $billingSvc->recordPayment(
                    $consultation->client,
                    (int) $consultation->centre_id,
                    $fee,
                    $data['payment_method'] ?? 'cash',
                    $payer,
                    $invoice,
                    $data['reference_no'] ?? null
                );
            }

            $nextStage = $consultation->requires_doctor_review
                ? 'in_consultation'
                : ($consultation->consultation_status === 'waiting_payment' ? 'triage_ready' : $consultation->consultation_status);

            $consultation->update([
                'billing_clearance_status' => 'paid',
                'consultation_status' => $nextStage,
                'pushed_to_doctor_at' => $consultation->requires_doctor_review && ! $consultation->pushed_to_doctor_at ? now() : $consultation->pushed_to_doctor_at,
            ]);

            if ($consultation->requires_doctor_review) {
                AlertService::notifyCentreDoctors(
                    (int) $consultation->centre_id,
                    "Intake Pushed to Doctor: {$consultation->visit_no}",
                    "{$consultation->client->full_name} cleared payment and requires clinical review.",
                    route('clinical.doctor', ['centre_id' => $consultation->centre_id, 'opd_id' => $consultation->id])
                );
            }

            AuditLogger::record('opd.fee_paid', $consultation, $consultation->centre_id, $old, $consultation->only(['consultation_status', 'billing_clearance_status']));

            $redir = back()->with('active_tab', 'queue')->with('success', "Fee recorded for {$consultation->visit_no}.");
            if ($payment) {
                $redir->with('receipt_payment_id', $payment->id);
            }

            return $redir;
        }

        if ($data['action'] === 'waive_fee') {
            abort_unless($user->roleEnum()->canManageGovernance(), 403, 'Only Manager or Top Director can waive consultation fees.');
            $reason = trim((string) ($data['reason'] ?? ''));
            abort_if($reason === '', 422, 'Waiver reason is mandatory.');

            $openInv = ClientInvoice::query()
                ->where('client_id', $consultation->client_id)
                ->whereIn('status', ['draft', 'issued', 'partial'])
                ->latest('id')
                ->first();

            if ($openInv && $openInv->balanceDue() > 0) {
                BillAdjustment::create([
                    'invoice_id' => $openInv->id,
                    'client_id' => $consultation->client_id,
                    'adjustment_type' => 'waiver',
                    'amount' => $openInv->balanceDue(),
                    'reason' => "OPD Waiver: {$reason}",
                    'status' => 'approved',
                    'requested_by' => $user->id,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);
                $billingSvc->recalculateInvoice($openInv);
            }

            $nextStage = $consultation->requires_doctor_review
                ? 'in_consultation'
                : ($consultation->consultation_status === 'waiting_payment' ? 'triage_ready' : $consultation->consultation_status);

            $consultation->update([
                'billing_clearance_status' => 'waived',
                'consultation_status' => $nextStage,
                'pushed_to_doctor_at' => $consultation->requires_doctor_review && ! $consultation->pushed_to_doctor_at ? now() : $consultation->pushed_to_doctor_at,
            ]);

            if ($consultation->requires_doctor_review) {
                AlertService::notifyCentreDoctors(
                    (int) $consultation->centre_id,
                    "Intake Pushed to Doctor: {$consultation->visit_no}",
                    "{$consultation->client->full_name} waived by HQ and queued for Doctor review.",
                    route('clinical.doctor', ['centre_id' => $consultation->centre_id, 'opd_id' => $consultation->id])
                );
            }

            AuditLogger::record('opd.fee_waived', $consultation, $consultation->centre_id, $old, $consultation->only(['consultation_status', 'billing_clearance_status']), $reason);

            return back()->with('active_tab', 'queue')->with('success', "Fee waived for {$consultation->visit_no}.");
        }

        if ($data['action'] === 'push_to_doctor') {
            if ($enforceGate && $consultation->billing_clearance_status === 'unpaid') {
                return back()->withErrors(['opd' => 'Consultation Fee must be paid or waived before pushing to Doctor.']);
            }

            $reason = trim((string) ($data['doctor_push_reason'] ?? '')) ?: 'Reception flagged for Doctor clinical assessment';
            $consultation->update([
                'requires_doctor_review' => true,
                'pushed_to_doctor_at' => now(),
                'doctor_push_reason' => $reason,
                'consultation_status' => 'in_consultation',
            ]);

            AlertService::notifyCentreDoctors(
                (int) $consultation->centre_id,
                "Intake Pushed to Doctor: {$consultation->visit_no}",
                "{$consultation->client->full_name} — {$reason}",
                route('clinical.doctor', ['centre_id' => $consultation->centre_id, 'opd_id' => $consultation->id])
            );

            AuditLogger::record('opd.pushed_to_doctor', $consultation, $consultation->centre_id, $old, ['doctor_push_reason' => $reason]);

            return back()->with('active_tab', 'queue')->with('success', "{$consultation->visit_no} pushed to Doctor queue.");
        }

        // advance_stage
        if ($enforceGate && $consultation->consultation_status === 'waiting_payment' && $consultation->billing_clearance_status === 'unpaid') {
            return back()->withErrors(['opd' => 'Pay or waive Consultation Fee before advancing this visit.']);
        }

        $next = match ($consultation->consultation_status) {
            'waiting_payment' => 'triage_ready',
            'triage_ready' => 'in_consultation',
            'in_consultation' => 'completed',
            default => $consultation->consultation_status,
        };

        $consultation->update([
            'consultation_status' => $next,
            'triage_notes' => ($data['triage_notes'] ?? null) ?: $consultation->triage_notes,
        ]);
        AuditLogger::record('opd.stage_advanced', $consultation, $consultation->centre_id, $old, ['consultation_status' => $next]);

        return back()->with('active_tab', 'queue')->with('success', "Visit {$consultation->visit_no} updated.");
    }
}
