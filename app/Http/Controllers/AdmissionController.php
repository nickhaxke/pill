<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\CentreTransfer;
use App\Models\Client;
use App\Models\ClientBelonging;
use App\Models\ClientBillingAgreement;
use App\Models\ClientCautionDeposit;
use App\Models\ClientGuardian;
use App\Models\OpdConsultation;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\ResidentialIntakeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function create(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $accessibleIds = $accessibleCentres->pluck('id')->all();

        $opdVisit = null;
        if ($request->filled('opd_id')) {
            $opdVisit = OpdConsultation::with(['client.primaryGuardian', 'centre'])->findOrFail((int) $request->input('opd_id'));
            $scope->assertCanAccessCentre($user, (int) $opdVisit->centre_id);
        }

        $residentialIntake = null;
        if ($request->filled('intake_id')) {
            $residentialIntake = AdmissionIntake::with(['client.primaryGuardian', 'centre', 'billingAgreement', 'cautionDeposit'])
                ->findOrFail((int) $request->input('intake_id'));
            $scope->assertCanAccessCentre($user, (int) $residentialIntake->centre_id);
        }

        $selectedCentreId = (int) ($request->input('centre_id') ?: ($residentialIntake?->centre_id ?? $opdVisit?->centre_id ?? $scope->activeFormCentreId($user)));
        if (! in_array($selectedCentreId, $accessibleIds, true)) {
            $selectedCentreId = $accessibleIds[0];
        }

        $bedsByCentre = RoomBed::query()
            ->whereIn('centre_id', $accessibleIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->groupBy('centre_id');

        $readyForBedIntakes = AdmissionIntake::query()
            ->with(['client.primaryGuardian', 'centre:id,code,name', 'doctorClearer:id,name', 'decider:id,name', 'billingAgreement.invoices'])
            ->whereIn('centre_id', $accessibleIds)
            ->whereNull('admission_id')
            ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
            ->whereNotNull('doctor_cleared_at')
            ->orderByDesc('emergency_flag')
            ->latest('doctor_cleared_at')
            ->get()
            ->filter(fn (AdmissionIntake $i) => $i->hasValidDoctorClearance())
            ->values();

        $existingClients = Client::query()
            ->with('primaryGuardian')
            ->whereDoesntHave('admissions', fn ($q) => $q->where('admission_status', 'active'))
            ->when(! $user->isGlobalRole(), function ($q) use ($accessibleIds) {
                $q->where(function ($sub) use ($accessibleIds) {
                    $sub->whereHas('admissions', fn ($a) => $a->whereIn('centre_id', $accessibleIds))
                        ->orWhereHas('admissionIntakes', fn ($i) => $i->whereIn('centre_id', $accessibleIds))
                        ->orWhereHas('opdConsultations', fn ($o) => $o->whereIn('centre_id', $accessibleIds));
                });
            })
            ->orderBy('full_name')
            ->get();

        $allTests = SystemLookup::forGroup('screening_test');
        $sameDayTests = $allTests->filter(fn ($t) => ($t->meta['timing'] ?? 'same_day') === 'same_day')->values();
        $followUpTests = $allTests->filter(fn ($t) => ($t->meta['timing'] ?? '') === 'follow_up')->values();

        $lookups = [
            'regions' => SystemLookup::forGroup('region'),
            'tribes' => SystemLookup::forGroup('tribe'),
            'substances' => SystemLookup::forGroup('substance'),
            'stay_programs' => SystemLookup::forGroup('stay_program'),
            'relationships' => SystemLookup::forGroup('guardian_relationship'),
            'referral_sources' => SystemLookup::forGroup('referral_source'),
            'legal_statuses' => SystemLookup::forGroup('legal_status'),
        ];

        $defaultMonths = (int) ($opdVisit?->recommended_program_months ?? AppSetting::intVal('default_intake_months', 3));
        $tariffs = ServiceTariff::with('centreOverrides')->whereIn('code', ['TRF-KIT01', 'TRF-STD01', 'TRF-VIP01'])->get()->keyBy('code');

        $centreFees = $accessibleCentres->mapWithKeys(function ($c) {
            $kit = ServiceTariff::resolveForCentre('TRF-KIT01', $c->id, 100000)['price'];
            $stay = ServiceTariff::resolveForCentre($c->monthlyTariffCode(), $c->id, $c->monthlyFallbackFee())['price'];

            return [$c->id => ['kit' => $kit, 'monthly' => $stay, 'tier' => strtoupper($c->tier)]];
        });

        return view('admissions.create', compact(
            'accessibleCentres',
            'selectedCentreId',
            'bedsByCentre',
            'opdVisit',
            'residentialIntake',
            'readyForBedIntakes',
            'existingClients',
            'sameDayTests',
            'followUpTests',
            'lookups',
            'defaultMonths',
            'tariffs',
            'centreFees',
        ));
    }

    public function store(Request $request, CentreScopeService $scope, BillingService $billingSvc, ResidentialIntakeService $intakeSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);

        $data = $request->validate([
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'bed_id' => ['required', 'integer', 'exists:rooms_beds,id'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'full_name' => ['required_without_all:existing_client_id,admission_intake_id,first_name', 'nullable', 'string', 'max:191'],
            'alias_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['required_without_all:existing_client_id,admission_intake_id', 'nullable', 'in:Male,Female'],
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
            'referral_source' => ['nullable', 'string', 'max:80'],
            'legal_status' => ['nullable', 'string', 'max:80'],
            'criminal_record_flag' => ['nullable', 'boolean'],
            'criminal_record_notes' => ['nullable', 'string', 'max:500'],
            'primary_substance' => ['required_without_all:existing_client_id,admission_intake_id', 'nullable', 'string', 'max:120'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'chronic_conditions' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['required_without_all:existing_client_id,admission_intake_id', 'nullable', 'string', 'max:191'],
            'guardian_phone' => ['required_without_all:existing_client_id,admission_intake_id', 'nullable', 'string', 'max:40'],
            'guardian_relationship' => ['nullable', 'string', 'max:80'],
            'guardian_street' => ['nullable', 'string', 'max:120'],
            'guardian_ward' => ['nullable', 'string', 'max:120'],
            'guardian_district' => ['nullable', 'string', 'max:120'],
            'guardian_region' => ['nullable', 'string', 'max:120'],
            'sponsor_full_name' => ['nullable', 'string', 'max:191'],
            'sponsor_relationship' => ['nullable', 'string', 'max:80'],
            'sponsor_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_email' => ['nullable', 'email', 'max:191'],
            'admitted_at' => ['required', 'date'],
            'planned_months' => ['required', 'integer', 'min:1', 'max:36'],
            'caution_money_amount' => ['nullable', 'numeric', 'min:0'],
            'medical_certificate_submitted' => ['nullable', 'boolean'],
            'contract_signed' => ['nullable', 'boolean'],
            'contract_house_manager' => ['nullable', 'string', 'max:191'],
            'contract_witness' => ['nullable', 'string', 'max:191'],
            'contract_resident' => ['nullable', 'string', 'max:191'],
            'contract_guardian' => ['nullable', 'string', 'max:191'],
            'screening_hiv' => ['nullable', 'in:pending,done,declined'],
            'screening_hep_b' => ['nullable', 'in:pending,done,declined'],
            'screening_tb_general' => ['nullable', 'in:pending,done,declined'],
            'screening_tests' => ['nullable', 'array'],
            'intake_notes' => ['nullable', 'string'],
            'belongings_items' => ['nullable', 'string'],
            'belongings_rows' => ['nullable', 'array'],
            'belongings_rows.*.item_name' => ['nullable', 'string', 'max:191'],
            'belongings_rows.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'belongings_rows.*.condition_notes' => ['nullable', 'string', 'max:255'],
            'generate_initial_bill' => ['nullable', 'boolean'],
            'payer_mode' => ['nullable', 'in:family,partial_sponsor,full_sponsor'],
            'sponsor_name' => ['nullable', 'string', 'max:191'],
            'monthly_agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'sponsor_monthly_share' => ['nullable', 'numeric', 'min:0'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $generateBill = $request->boolean('generate_initial_bill', false);
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('clients', 'local') : null;

        if (! empty($data['initial_payment_amount']) && (float) $data['initial_payment_amount'] > 0) {
            abort_unless($user->hasPermission('finance.billing'), 403, 'Recording admission payments requires finance.billing permission.');
        }

        $admission = DB::transaction(function () use ($data, $centreId, $user, $generateBill, $billingSvc, $intakeSvc, $photoPath, $scope) {
            /** @var RoomBed $bed */
            $bed = RoomBed::query()->lockForUpdate()->findOrFail((int) $data['bed_id']);

            if ((int) $bed->centre_id !== $centreId) {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed does not belong to the chosen centre.']);
            }

            if ($bed->status !== 'available') {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed is already occupied or under maintenance.']);
            }

            $intake = null;
            if (! empty($data['admission_intake_id'])) {
                $intake = AdmissionIntake::query()->with('client')->lockForUpdate()->findOrFail((int) $data['admission_intake_id']);
                $scope->assertCanAccessCentre($user, (int) $intake->centre_id);
                $intakeSvc->assertReadyForBedAssignment($intake, $bed, $centreId);
                $data['existing_client_id'] = $intake->client_id;
            }

            if (! empty($data['existing_client_id'])) {
                $client = Client::findOrFail((int) $data['existing_client_id']);
                $clientCentre = $client->currentCentreId();
                if ($clientCentre !== null) {
                    $scope->assertCanAccessCentre($user, $clientCentre);
                } elseif (! $user->isGlobalRole()) {
                    abort(403, 'Selected client is outside your centre scope.');
                }
                if ($client->admissions()->where('admission_status', 'active')->exists()) {
                    throw ValidationException::withMessages(['existing_client_id' => 'Client already has an active stay.']);
                }
                $client->update([
                    'status' => 'active',
                    'photo_path' => $photoPath ?: $client->photo_path,
                    'allergies' => ($data['allergies'] ?? null) ?: $client->allergies,
                    'chronic_conditions' => ($data['chronic_conditions'] ?? null) ?: $client->chronic_conditions,
                    'region' => ($data['region'] ?? null) ?: $client->region,
                    'tribe' => ($data['tribe'] ?? null) ?: $client->tribe,
                    'national_id' => ($data['national_id'] ?? null) ?: $client->national_id,
                    'home_address' => ($data['home_address'] ?? null) ?: $client->home_address,
                ]);
            } else {
                $codeSuffix = strtoupper(Str::random(4));
                $nameParts = Client::resolveNameParts(
                    $data['first_name'] ?? null,
                    $data['middle_name'] ?? null,
                    $data['last_name'] ?? null,
                    $data['full_name'] ?? null
                );
                $client = Client::create([
                    'client_code' => 'SH-'.now()->format('Y').'-'.$codeSuffix,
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
                    'referral_source' => $data['referral_source'] ?? null,
                    'legal_status' => $data['legal_status'] ?? null,
                    'criminal_record_flag' => ! empty($data['criminal_record_flag']),
                    'criminal_record_notes' => $data['criminal_record_notes'] ?? null,
                    'primary_substance' => $data['primary_substance'],
                    'allergies' => $data['allergies'] ?? null,
                    'chronic_conditions' => $data['chronic_conditions'] ?? null,
                    'consent_signed' => ! empty($data['contract_signed']),
                    'status' => 'active',
                    'created_by' => $user->id,
                ]);
            }

            $hasSeparateSponsor = ! empty($data['sponsor_full_name']) && ! empty($data['sponsor_phone']);

            if (! empty($data['guardian_name']) && ! empty($data['guardian_phone'])) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'is_primary' => true],
                    [
                        'role_type' => $hasSeparateSponsor ? 'next_of_kin' : 'both',
                        'full_name' => $data['guardian_name'],
                        'relationship' => ($data['guardian_relationship'] ?? null) ?: 'Parent / Guardian',
                        'phone' => $data['guardian_phone'],
                        'street' => $data['guardian_street'] ?? null,
                        'ward' => $data['guardian_ward'] ?? null,
                        'district' => $data['guardian_district'] ?? null,
                        'region' => $data['guardian_region'] ?? null,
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
                        'email' => $data['sponsor_email'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => false,
                    ]
                );
            }

            $opdId = $data['opd_consultation_id'] ?? null;
            $inquiryId = null;
            if ($opdId) {
                $opd = OpdConsultation::find($opdId);
                if ($opd) {
                    $scope->assertCanAccessCentre($user, (int) $opd->centre_id);
                    $inquiryId = $opd->inquiry_id;
                    $opd->update(['consultation_status' => 'converted_to_admission']);
                    $opd->inquiry?->update(['status' => 'admitted']);
                }
            }

            $testsMap = $data['screening_tests'] ?? [];
            $hivVal = ($data['screening_hiv'] ?? null) ?: (($testsMap['hiv_rapid'] ?? 'pending') === 'pending' ? 'pending' : 'done');
            $hepVal = ($data['screening_hep_b'] ?? null) ?: (($testsMap['hep_b'] ?? 'pending') === 'pending' ? 'pending' : 'done');
            $tbVal = ($data['screening_tb_general'] ?? null) ?: (($testsMap['tb_screen'] ?? 'pending') === 'pending' ? 'pending' : 'done');

            $admittedAt = Carbon::parse($data['admitted_at']);
            $cautionAmount = (float) ($data['caution_money_amount'] ?? 0);
            $paidUpfront = (float) ($data['initial_payment_amount'] ?? 0);
            $contractSigned = ! empty($data['contract_signed'])
                || ! empty($data['contract_resident'])
                || ! empty($data['contract_guardian']);
            $contractSignatures = $contractSigned ? [
                'house_manager' => ($data['contract_house_manager'] ?? null) ?: $user->name,
                'witness' => $data['contract_witness'] ?? null,
                'resident' => ($data['contract_resident'] ?? null) ?: $client->full_name,
                'guardian' => ($data['contract_guardian'] ?? null) ?: ($client->primaryGuardian?->full_name ?? null),
                'effective_date' => $admittedAt->toDateString(),
            ] : null;

            $admission = Admission::create([
                'admission_code' => 'ADM-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'client_id' => $client->id,
                'centre_id' => $centreId,
                'bed_id' => $bed->id,
                'inquiry_id' => $inquiryId ?? $intake?->inquiry_id,
                'opd_consultation_id' => $opdId,
                'admission_intake_id' => $intake?->id,
                'admitted_at' => $admittedAt->toDateString(),
                'probation_ends_at' => $admittedAt->copy()->addDays(90)->toDateString(),
                'planned_months' => (int) $data['planned_months'],
                'expected_discharge_at' => $admittedAt->copy()->addMonths((int) $data['planned_months'])->toDateString(),
                'caution_money_amount' => $cautionAmount,
                'caution_money_status' => ($cautionAmount > 0 && $paidUpfront >= $cautionAmount) ? 'held' : 'unpaid',
                'admission_status' => 'active',
                'screening_hiv' => $hivVal,
                'screening_hep_b' => $hepVal,
                'screening_tb_general' => $tbVal,
                'screening_tests' => $testsMap,
                'medical_certificate_submitted' => ! empty($data['medical_certificate_submitted']),
                'contract_signed_at' => $contractSigned ? $admittedAt->toDateString() : null,
                'contract_signatures' => $contractSignatures,
                'intake_notes' => $data['intake_notes'] ?? null,
                'admitted_by' => $user->id,
            ]);

            $bed->update(['status' => 'occupied']);

            if ($intake) {
                $intake->update([
                    'admission_id' => $admission->id,
                    'intake_stage' => AdmissionIntake::STAGE_ADMITTED,
                    'updated_by' => $user->id,
                ]);
                if ($intake->billingAgreement) {
                    $intake->billingAgreement->update(['admission_id' => $admission->id]);
                }
                if ($intake->cautionDeposit) {
                    $intake->cautionDeposit->update(['admission_id' => $admission->id]);
                }
                // Deterministically backfill pre-admission clinical records linked to this intake episode
                app(\App\Services\DoctorClinicalService::class)->linkIntakeClinicalRecordsToAdmission($intake, $admission);
            } elseif ($cautionAmount > 0) {
                // Separate Refundable Caution Deposit Liability (NEVER posted into revenue invoices!)
                ClientCautionDeposit::create([
                    'deposit_ref' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                    'centre_id' => $centreId,
                    'client_id' => $client->id,
                    'admission_id' => $admission->id,
                    'required_amount' => $cautionAmount,
                    'held_amount' => 0,
                    'status' => 'pending',
                ]);
            }

            if (! empty($data['belongings_items'])) {
                $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['belongings_items']) ?: []));
                foreach ($lines as $line) {
                    ClientBelonging::create([
                        'admission_id' => $admission->id,
                        'item_name' => $line,
                        'quantity' => 1,
                        'custody_status' => 'held_in_safe',
                        'logged_by' => $user->id,
                    ]);
                }
            }

            foreach ($data['belongings_rows'] ?? [] as $row) {
                $itemName = trim((string) ($row['item_name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }
                ClientBelonging::create([
                    'admission_id' => $admission->id,
                    'item_name' => $itemName,
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'condition_notes' => $row['condition_notes'] ?? null,
                    'custody_status' => 'held_in_safe',
                    'logged_by' => $user->id,
                ]);
            }

            $shouldGenerateBill = $intake
                ? ($intake->billingAgreement === null && array_key_exists('generate_initial_bill', $data) ? (bool) $data['generate_initial_bill'] : $intake->billingAgreement === null)
                : $generateBill;

            if ($shouldGenerateBill) {
                $centre = Centre::findOrFail($centreId);
                $kitResolved = ServiceTariff::resolveForCentre('TRF-KIT01', $centreId, 100000);
                $stayResolved = ServiceTariff::resolveForCentre($centre->monthlyTariffCode(), $centreId, $centre->monthlyFallbackFee());

                $kitTariff = $kitResolved['tariff'];
                $stayTariff = $stayResolved['tariff'];
                $monthlyFee = array_key_exists('monthly_agreed_fee', $data) && $data['monthly_agreed_fee'] !== null
                    ? (float) $data['monthly_agreed_fee']
                    : $stayResolved['price'];
                $payerMode = $data['payer_mode'] ?? 'family';
                $sponsorShare = $payerMode === 'full_sponsor'
                    ? $monthlyFee
                    : ($payerMode === 'partial_sponsor' ? min($monthlyFee, (float) ($data['sponsor_monthly_share'] ?? 0)) : 0);

                $agreement = ClientBillingAgreement::create([
                    'admission_id' => $admission->id,
                    'admission_intake_id' => $intake?->id,
                    'opd_consultation_id' => $opdId,
                    'client_id' => $client->id,
                    'payer_mode' => $payerMode,
                    'sponsor_name' => $data['sponsor_name'] ?? null,
                    'monthly_agreed_fee' => $monthlyFee,
                    'sponsor_monthly_share' => $sponsorShare,
                    'family_monthly_share' => max(0, $monthlyFee - $sponsorShare),
                    'billing_cycle_day' => $admittedAt->day,
                    'financial_clearance_status' => 'unpaid',
                    'created_by' => $user->id,
                ]);
                if ($intake) {
                    $intake->update(['billing_agreement_id' => $agreement->id]);
                }

                $period = $admittedAt->format('Y-m');
                if ($kitTariff && $kitResolved['price'] > 0) {
                    $kitPayer = $payerMode === 'full_sponsor' ? 'sponsor' : 'family';
                    $kitInv = $billingSvc->getOrCreateOpenInvoice($client, $centreId, $agreement->id, $kitPayer, $period);
                    $billingSvc->postBillItem(
                        $client,
                        $centreId,
                        $kitTariff->name,
                        1,
                        $kitResolved['price'],
                        'admission_kit',
                        $admission->id,
                        $kitTariff,
                        $kitInv,
                        $agreement->id
                    );
                }

                $billingSvc->postSplitMonthlyCharge($admission, $agreement, $period, $stayTariff);

                if ($paidUpfront > 0) {
                    $payerName = $client->guardians()->first()?->full_name ?? $client->full_name;
                    $billingSvc->recordPayment(
                        $client,
                        $centreId,
                        $paidUpfront,
                        $data['payment_method'] ?? 'mpesa',
                        $payerName,
                        null,
                        $data['payment_reference'] ?? null
                    );
                }
            }

            AuditLogger::record('admission.created', $admission, $centreId, null, [
                'admission_code' => $admission->admission_code,
                'client_id' => $client->id,
                'bed_id' => $bed->id,
                'billed' => $generateBill,
            ]);

            return $admission;
        });

        return redirect()
            ->route('clients.show', $admission->client_id)
            ->with('success', "Client admitted cleanly ({$admission->admission_code}).");
    }

    public function transfer(Request $request, Admission $admission, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.approve'), 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);
        abort_unless($admission->admission_status === 'active', 422, 'Only active admissions can be transferred.');

        $data = $request->validate([
            'to_centre_id' => ['required', 'integer', 'exists:centres,id'],
            'to_bed_id' => ['required', 'integer', 'exists:rooms_beds,id'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $scope->assertCanAccessCentre($user, (int) $data['to_centre_id']);

        DB::transaction(function () use ($admission, $data, $user) {
            $oldCentreId = (int) $admission->centre_id;
            $oldBedId = $admission->bed_id;

            $newBed = RoomBed::query()->lockForUpdate()->findOrFail((int) $data['to_bed_id']);
            if ((int) $newBed->centre_id !== (int) $data['to_centre_id'] || $newBed->status !== 'available') {
                throw ValidationException::withMessages(['to_bed_id' => 'Target bed is invalid or already occupied.']);
            }

            if ($oldBedId) {
                RoomBed::where('id', $oldBedId)->update(['status' => 'available']);
            }
            $newBed->update(['status' => 'occupied']);

            $admission->update([
                'centre_id' => (int) $data['to_centre_id'],
                'bed_id' => $newBed->id,
            ]);

            CentreTransfer::create([
                'admission_id' => $admission->id,
                'from_centre_id' => $oldCentreId,
                'to_centre_id' => (int) $data['to_centre_id'],
                'from_bed_id' => $oldBedId,
                'to_bed_id' => $newBed->id,
                'reason' => $data['reason'],
                'approved_by' => $user->id,
                'transferred_at' => now(),
            ]);

            AuditLogger::record(
                'admission.transferred',
                $admission,
                (int) $data['to_centre_id'],
                ['centre_id' => $oldCentreId, 'bed_id' => $oldBedId],
                ['centre_id' => (int) $data['to_centre_id'], 'bed_id' => $newBed->id],
                $data['reason']
            );
        });

        return back()->with('success', 'Client transferred and bed allocation updated.');
    }

    public function discharge(Request $request, Admission $admission, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.approve'), 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);
        abort_unless($admission->admission_status === 'active', 422, 'This admission has already been discharged.');

        $data = $request->validate([
            'discharge_type' => ['required', 'string', 'max:40'],
            'reason' => ['nullable', 'string', 'max:500'],
            'confirm_belongings_checklist' => ['nullable', 'boolean'],
            'returned_belonging_ids' => ['nullable', 'array'],
            'returned_belonging_ids.*' => ['integer'],
        ]);

        // Belongings Return Gate when submitted with UI Exit Checklist
        $heldIds = $admission->belongings()->where('custody_status', 'held_in_safe')->pluck('id')->all();
        if ($request->boolean('confirm_belongings_checklist') && ! empty($heldIds)) {
            $checked = array_map('intval', $data['returned_belonging_ids'] ?? []);
            $unreturned = array_diff($heldIds, $checked);
            if (! empty($unreturned)) {
                return back()->withErrors([
                    'belongings' => 'Confirm and check ALL client belongings held in safe custody before discharging.',
                ]);
            }
        }

        // Rule 5.4: Discharge Financial Clearance Gate
        $clearance = $billing->canDischargeClient($admission);
        if (! $clearance['allowed']) {
            return back()->withErrors([
                'discharge' => 'DISCHARGE BLOCKED (Rule 5.4): Outstanding balance of TZS '.number_format($clearance['balance']).' must be cleared or approved on a Credit Plan by Manager / Top Director.',
            ]);
        }

        DB::transaction(function () use ($admission, $data, $user) {
            $oldStatus = $admission->admission_status;

            $admission->update([
                'admission_status' => 'discharged',
                'actual_discharge_at' => today()->toDateString(),
                'discharge_type' => $data['discharge_type'],
            ]);

            if ($admission->bed_id) {
                RoomBed::where('id', $admission->bed_id)->update(['status' => 'available']);
            }

            $admission->belongings()
                ->where('custody_status', 'held_in_safe')
                ->update([
                    'custody_status' => 'returned_at_discharge',
                    'returned_by' => $user->id,
                    'returned_at' => now(),
                ]);

            $admission->client->update([
                'status' => $data['discharge_type'] === 'graduated' ? 'aftercare' : 'discharged',
            ]);

            if (! in_array(strtolower((string) $data['discharge_type']), ['deceased'], true)) {
                $intervalDays = max(7, \App\Models\AppSetting::intVal('clinical_aftercare_default_interval_days', 30));
                \App\Models\AftercareFollowup::create([
                    'client_id' => $admission->client_id,
                    'admission_id' => $admission->id,
                    'centre_id' => (int) $admission->centre_id,
                    'assigned_to' => $user->id,
                    'followup_date' => today()->addDays($intervalDays)->toDateString(),
                    'milestone_stage' => 'month_1',
                    'contact_channel' => 'phone',
                    'contact_person' => 'client',
                    'sobriety_status' => 'sober',
                    'risk_level' => 'low',
                    'notes' => "Auto-scheduled Month 1 aftercare check-in following discharge ({$data['discharge_type']}).",
                    'status' => 'scheduled',
                    'logged_by' => $user->id,
                ]);
            }

            AuditLogger::record(
                'admission.discharged',
                $admission,
                (int) $admission->centre_id,
                ['admission_status' => $oldStatus],
                ['admission_status' => 'discharged', 'discharge_type' => $data['discharge_type']],
                $data['reason'] ?? null
            );
        });

        return back()->with('success', 'Client discharged cleanly and bed released.');
    }

    public function onboard(Request $request, Admission $admission, ResidentialIntakeService $intakeSvc): RedirectResponse
    {
        $intakeSvc->confirmOnboarding($request->user(), $admission);

        return back()->with('success', "Resident onboarding confirmed for {$admission->admission_code}.");
    }
}
