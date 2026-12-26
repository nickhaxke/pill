<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClientCautionDeposit;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\Inquiry;
use App\Models\NursingVital;
use App\Models\OpdConsultation;
use App\Models\PaymentRefund;
use App\Models\Role;
use App\Models\RoomBed;
use App\Models\TherapySession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceptionAndCashierSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createUserWithRole(string $roleSlug, ?Centre $centre = null, string $email = 'staff@shms.local'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::create([
            'name' => ucfirst($roleSlug).' User',
            'email' => $email,
            'password' => Hash::make('password'),
            'role_key' => in_array($roleSlug, ['top_director', 'manager', 'assistant_manager', 'accountant', 'head_supervisor', 'assistant_supervisor', 'cook', 'doctor', 'nurse', 'psychologist', 'counsellor', 'program_manager'], true) ? $roleSlug : 'assistant_supervisor',
            'scope_mode' => $centre ? 'single' : 'global',
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id => ['centre_id' => $centre?->id, 'is_primary' => true]]);
        if ($centre) {
            $user->centres()->sync([$centre->id]);
        }

        return $user->fresh();
    }

    /**
     * Acceptance Criteria 1, 2, 3, 4, 12, 13, 14:
     * Simplified 3-area Reception, duplicate prevention, Client File visibility, strict PHI isolation,
     * post-handover lock, and centre-level data isolation.
     */
    public function test_reception_full_lifecycle_security_and_isolation(): void
    {
        Storage::fake('local');

        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $receptionist = $this->createUserWithRole('receptionist', $kigMen, 'rec.kig@shms.local');
        $otherCentreRec = $this->createUserWithRole('receptionist', $mwanza, 'rec.mwz@shms.local');
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = User::where('role_key', 'nurse')->firstOrFail();
        $psych = User::where('role_key', 'psychologist')->firstOrFail();

        // 1. Receptionist sees the 3 primary areas cleanly — zero clinical PHI
        $this->actingAs($receptionist)->get(route('reception.index'))
            ->assertOk()
            ->assertDontSee('High Suicide Risk')
            ->assertDontSee('Withdrawal Risk');
        $this->actingAs($receptionist)->get(route('reception.index', ['tab' => 'arrival']))->assertOk();
        $this->actingAs($receptionist)->get(route('reception.index', ['tab' => 'inquiries']))->assertOk();
        $this->actingAs($receptionist)->get(route('reception.reports'))->assertOk();

        // Receptionist CANNOT access clinical workspaces, cashier, billing, approvals, or bed admission
        $this->actingAs($receptionist)->get(route('clinical.doctor'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('clinical.nurse'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('cashier.dashboard'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('billing.index'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('approvals.index'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('admissions.create'))->assertForbidden();

        // 2. Inquiry creation + follow-up update + single-conversion lock
        $this->actingAs($receptionist)->post(route('reception.inquiries.store'), [
            'centre_id' => $kigMen->id,
            'caller_name' => 'Mama Baraka',
            'caller_phone' => '+255712111222',
            'relationship' => 'Mother',
            'channel' => 'phone',
            'client_alias' => 'Baraka',
            'substance_concern' => 'Alcohol',
        ])->assertRedirect();

        $inquiry = Inquiry::latest('id')->firstOrFail();
        $this->assertEquals('new', $inquiry->status);

        $this->actingAs($receptionist)->put(route('reception.inquiries.update', $inquiry), [
            'status' => 'follow_up',
            'follow_up_at' => today()->addDays(2)->toDateString(),
            'notes' => 'Family confirmed arrival tomorrow.',
        ])->assertRedirect();
        $this->assertEquals('follow_up', $inquiry->fresh()->status);

        // 3. Create Draft intake from Inquiry (zero duplicate Client, no OPD created!)
        $opdCountBefore = OpdConsultation::count();
        $clientCountBefore = Client::count();
        $docFile = UploadedFile::fake()->create('referral.pdf', 120, 'application/pdf');

        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'draft',
            'inquiry_id' => $inquiry->id,
            'centre_id' => $kigMen->id,
            'first_name' => 'Baraka',
            'last_name' => 'Mwamba',
            'gender' => 'Male',
            'national_id' => '19920101-12345-00001-12',
            'phone' => '+255712111333',
            'arrival_mode' => 'adult_self_referral',
            'primary_substance' => 'Alcohol',
            'reason_for_rehab' => 'Seeking residential sobriety support.',
            'supporting_documents' => [$docFile],
            'document_labels' => ['Hospital Referral Letter'],
        ])->assertRedirect();

        $this->assertEquals($opdCountBefore, OpdConsultation::count(), 'New residential arrival MUST NOT create legacy OPD record.');
        $this->assertEquals($clientCountBefore + 1, Client::count());
        $intake = AdmissionIntake::latest('id')->firstOrFail();
        $this->assertEquals(AdmissionIntake::STAGE_DRAFT, $intake->intake_stage);
        $this->assertEquals('adult_self_referral', $intake->arrival_mode);
        $this->assertNull($intake->client->primaryGuardian, 'No fake guardian should be invented for adult self-referral.');
        $this->assertEquals('converted', $inquiry->fresh()->status);

        // Duplicate NIDA registration is blocked to prevent duplicate Client files
        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'draft',
            'centre_id' => $kigMen->id,
            'first_name' => 'Baraka',
            'last_name' => 'Duplicate',
            'gender' => 'Male',
            'national_id' => '19920101-12345-00001-12',
            'arrival_mode' => 'adult_self_referral',
        ])->assertSessionHasErrors('national_id');

        // Duplicate inquiry conversion MUST be blocked
        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'draft',
            'inquiry_id' => $inquiry->id,
            'centre_id' => $kigMen->id,
            'first_name' => 'Duplicate',
            'last_name' => 'Attempt',
            'gender' => 'Male',
            'arrival_mode' => 'adult_self_referral',
        ])->assertSessionHasErrors('inquiry_id');

        // 4. Client File is immediately visible in Client Directory & Global Search for authorized staff
        $this->actingAs($receptionist)->get(route('clients.index', ['q' => 'Mwamba']))
            ->assertOk()
            ->assertSee('Baraka Mwamba');
        $this->actingAs($receptionist)->getJson(route('clients.lookup', ['q' => 'Mwamba']))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Baraka Mwamba']);

        // 5. Resume Draft and Hand Over to Clinical Team (ZERO duplicate Client created!)
        $clientCountMid = Client::count();
        $this->actingAs($receptionist)->put(route('reception.intakes.update', $intake), [
            'submit_action' => 'handover',
            'first_name' => 'Baraka',
            'last_name' => 'Mwamba',
            'gender' => 'Male',
            'arrival_mode' => 'adult_self_referral',
            'primary_substance' => 'Alcohol',
            'reason_for_rehab' => 'Confirmed ready for residential intake screening.',
        ])->assertRedirect();

        $this->assertEquals($clientCountMid, Client::count(), 'Resuming draft must NOT create duplicate client.');
        $intake->refresh();
        $this->assertEquals(AdmissionIntake::STAGE_AWAITING_CLINICAL, $intake->intake_stage);

        // Post-handover locks: Receptionist CANNOT edit, upload docs, or cancel after clinical handover
        $this->actingAs($receptionist)->put(route('reception.intakes.update', $intake), [
            'submit_action' => 'draft',
            'arrival_mode' => 'adult_self_referral',
        ])->assertForbidden();

        $this->actingAs($receptionist)->post(route('reception.intakes.withdraw', $intake), [
            'withdrawn_reason' => 'Unauthorized post-handover cancel attempt',
        ])->assertForbidden();

        $this->actingAs($receptionist)->post(route('reception.intakes.documents.store', $intake), [
            'label' => 'Late Doc',
            'document' => UploadedFile::fake()->create('late.pdf', 50, 'application/pdf'),
        ])->assertForbidden();

        // 6. P0 CLINICAL PRIVACY & EDIT-BYPASS PROTECTION ON CLIENT FILE (/clients/{client})
        ClientAssessment::create([
            'client_id' => $intake->client_id,
            'centre_id' => $kigMen->id,
            'withdrawal_risk_level' => 'severe',
            'suicide_risk_level' => 'high_urgent',
            'clinical_impression' => 'SECRET_CLINICAL_IMPRESSION_XYZ',
            'medical_officer_comments' => 'SECRET_DOCTOR_COMMENT_XYZ',
            'assessed_by' => $doctor->id,
        ]);
        NursingVital::create([
            'centre_id' => $kigMen->id,
            'client_id' => $intake->client_id,
            'nurse_id' => $nurse->id,
            'recorded_at' => now(),
            'bp_systolic' => 145,
            'bp_diastolic' => 92,
            'pulse' => 104,
            'temp_c' => 37.8,
            'nursing_note' => 'SECRET_NURSING_VITALS_NOTE_XYZ',
        ]);
        $seededAdmission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        TherapySession::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $seededAdmission->id,
            'client_id' => $seededAdmission->client_id,
            'psychologist_id' => $psych->id,
            'session_date' => today()->toDateString(),
            'mode' => 'individual',
            'progress_score' => 3,
            'relapse_risk' => 'high',
            'confidential_clinical_notes' => 'SECRET_PSYCH_CONFIDENTIAL_XYZ',
            'parent_safe_summary' => 'SECRET_THERAPY_SUMMARY_XYZ',
        ]);
        $this->actingAs($receptionist)->get(route('clients.show', $seededAdmission->client_id))
            ->assertOk()
            ->assertDontSee('SECRET_PSYCH_CONFIDENTIAL_XYZ')
            ->assertDontSee('SECRET_THERAPY_SUMMARY_XYZ');

        // Pure Receptionist viewing Client File sees administrative info ONLY — ZERO clinical PHI or billing!
        $recFileRes = $this->actingAs($receptionist)->get(route('clients.show', $intake->client_id))->assertOk();
        $recFileRes->assertSee('Baraka Mwamba')
            ->assertSee($intake->intake_ref)
            ->assertDontSee('SECRET_CLINICAL_IMPRESSION_XYZ')
            ->assertDontSee('SECRET_DOCTOR_COMMENT_XYZ')
            ->assertDontSee('SECRET_NURSING_VITALS_NOTE_XYZ')
            ->assertDontSee('SECRET_PSYCH_CONFIDENTIAL_XYZ')
            ->assertDontSee('SECRET_THERAPY_SUMMARY_XYZ');

        // Direct URLs to clinical & billing tabs MUST return 403 for pure Receptionist
        foreach (['assessment', 'itp', 'doctor', 'vitals', 'psychology', 'billing'] as $restrictedTab) {
            $this->actingAs($receptionist)->get(route('clients.show', ['client' => $intake->client_id, 'tab' => $restrictedTab]))->assertForbidden();
        }

        // Pure Receptionist CANNOT bypass admissions.manage to edit client file or add guardians
        $this->actingAs($receptionist)->put(route('clients.update', $intake->client_id), [
            'full_name' => 'Hacked Name',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
        ])->assertForbidden();

        // Cross-centre isolation on intake summary, documents, and client file
        $this->actingAs($receptionist)->get(route('reception.intakes.show', $intake))
            ->assertOk()
            ->assertSee($intake->intake_ref)
            ->assertSee('Baraka Mwamba');
        $this->actingAs($otherCentreRec)->get(route('reception.intakes.show', $intake))->assertForbidden();
        $this->actingAs($otherCentreRec)->get(route('clients.show', $intake->client_id))->assertForbidden();
        $this->actingAs($otherCentreRec)->get(route('files.intake.document', ['intake' => $intake->id, 'index' => 0]))->assertForbidden();
        $this->actingAs($receptionist)->get(route('files.intake.document', ['intake' => $intake->id, 'index' => 0]))->assertOk();

        // 7. Live duplicate search returns Baraka & open duplicate intake for reused client is blocked
        $this->actingAs($receptionist)->getJson(route('reception.search-clients', ['q' => 'Mwamba']))
            ->assertOk()
            ->assertJsonFragment(['full_name' => 'Baraka Mwamba']);

        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'draft',
            'existing_client_id' => $intake->client_id,
            'centre_id' => $kigMen->id,
            'arrival_mode' => 'adult_self_referral',
        ])->assertSessionHasErrors('existing_client_id');

        // 8. Immediate Emergency Clinical Alert bypasses payment and NEVER creates an Admission
        $admCountBefore = Admission::count();
        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'emergency',
            'centre_id' => $kigMen->id,
            'first_name' => 'Neema',
            'last_name' => 'Emergency',
            'gender' => 'Female',
            'arrival_mode' => 'adult_self_referral',
            'emergency_notes' => 'Acute withdrawal tremors at reception gate.',
        ])->assertRedirect();

        $emgIntake = AdmissionIntake::latest('id')->firstOrFail();
        $this->assertTrue($emgIntake->emergency_flag);
        $this->assertEquals(AdmissionIntake::STAGE_EMERGENCY_HOLD, $emgIntake->intake_stage);
        $this->assertEquals($admCountBefore, Admission::count(), 'Emergency alert MUST NEVER create an unauthorized Admission.');
    }

    /**
     * Acceptance Criteria 5, 6, 7, 8, 9, 10, 13, 14:
     * Approved Workflow Sequence: RECEPTION -> CLIENT FILE -> DOCTOR -> CASHIER -> ADMISSION AUTHORIZATION -> ROOM/BED ALLOCATION -> ADMISSION COMPLETE.
     * Enforces verified authority matrix, duplicate invoice/payment prevention, independent adjustment approval, and bed gates.
     */
    public function test_residential_gates_and_complete_cashier_governance(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $receptionist = $this->createUserWithRole('receptionist', $kigMen, 'rec2.kig@shms.local');
        $cashier = $this->createUserWithRole('cashier', $kigMen, 'cashier.kig@shms.local');
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $mwzSup = $this->createUserWithRole('head_supervisor', $mwanza, 'sup.mwz.test@shms.local');
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $asstMgr = User::where('role_key', 'assistant_manager')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = User::where('role_key', 'nurse')->firstOrFail();
        $nurse->centres()->syncWithoutDetaching([$kigMen->id]);
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        // 1. Reception hands over arrival to Clinical Team
        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'handover',
            'centre_id' => $kigMen->id,
            'first_name' => 'Hassan',
            'last_name' => 'RehabTest',
            'gender' => 'Male',
            'arrival_mode' => 'with_guardian',
            'guardian_name' => 'Baba Hassan',
            'guardian_relationship' => 'Father',
            'guardian_phone' => '+255714000999',
            'primary_substance' => 'Heroin',
            'reason_for_rehab' => 'Long-term residential rehabilitation.',
        ])->assertRedirect();
        $intake = AdmissionIntake::latest('id')->firstOrFail();

        // Owner-approved simplified flow: Cashier immediately sees newly registered unpaid client on Cashier dashboard!
        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Hassan RehabTest');

        // 2. Nurse performs initial triage — CANNOT issue Doctor Section R clearance (403!); Receptionist & Cashier ALSO blocked (403!)
        $this->actingAs($nurse)->post(route('clinical.intakes.assess', $intake), [
            'withdrawal_risk_level' => 'moderate',
            'clinical_recommendation' => 'suitable_for_doctor_review',
            'clinical_impression' => 'Baseline vitals stable.',
        ])->assertRedirect();
        $this->assertEquals(AdmissionIntake::STAGE_CLINICAL_COMPLETED, $intake->fresh()->intake_stage);

        $this->actingAs($nurse)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Nurse attempting illegal Section R clearance.',
        ])->assertForbidden();
        $this->actingAs($receptionist)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Receptionist attempting illegal Section R clearance.',
        ])->assertForbidden();
        $this->actingAs($cashier)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Cashier attempting illegal Section R clearance.',
        ])->assertForbidden();

        // Bed allocation MUST fail without Doctor clearance, Cashier clearance & Admission authorization
        $freeBed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->firstOrFail();
        $this->actingAs($sup)->post(route('admissions.store'), [
            'admission_intake_id' => $intake->id,
            'centre_id' => $kigMen->id,
            'bed_id' => $freeBed->id,
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
        ])->assertSessionHasErrors('admission_intake_id');

        // 3. Doctor issues SOLE Section R Medical Clearance -> transitions DIRECTLY to Ready for Room/Bed (STAGE_READY_FOR_BED)
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Medically cleared for residential rehabilitation.',
        ])->assertRedirect();
        $intake->refresh();
        $this->assertTrue($intake->hasValidDoctorClearance());
        $this->assertEquals(AdmissionIntake::STAGE_READY_FOR_BED, $intake->intake_stage);

        // 4. Cashier sets up Admission Billing + Separate Caution Deposit (ZERO TRF-CON01; Duplicate invoices prevented!)
        $this->actingAs($cashier)->post(route('cashier.intakes.setup-billing', $intake), [
            'payer_mode' => 'family',
            'monthly_agreed_fee' => 500000,
            'caution_money_amount' => 100000,
        ])->assertRedirect();

        $invoiceCountAfterFirst = ClientInvoice::where('client_id', $intake->client_id)->count();
        // Calling setup-billing a second time MUST NOT create duplicate invoices
        $this->actingAs($cashier)->post(route('cashier.intakes.setup-billing', $intake), [
            'payer_mode' => 'family',
            'monthly_agreed_fee' => 500000,
            'caution_money_amount' => 100000,
        ])->assertRedirect();
        $this->assertEquals($invoiceCountAfterFirst, ClientInvoice::where('client_id', $intake->client_id)->count(), 'Duplicate invoices must be prevented.');

        $intake->refresh();
        $invoice = ClientInvoice::where('agreement_id', $intake->billing_agreement_id)->firstOrFail();
        $deposit = ClientCautionDeposit::where('admission_intake_id', $intake->id)->firstOrFail();
        $this->assertDatabaseMissing('client_bill_items', ['invoice_id' => $invoice->id, 'source_type' => 'opd_consultation']);
        $this->assertDatabaseMissing('client_bill_items', ['invoice_id' => $invoice->id, 'source_type' => 'caution_money']);

        // Unauthorized financial adjustment self-approval blocked!
        $this->actingAs($cashier)->post(route('cashier.adjustments.store', $invoice), [
            'adjustment_type' => 'discount',
            'amount' => 50000,
            'reason' => 'Family requested discount.',
        ])->assertRedirect();
        $pendingAdj = BillAdjustment::latest('id')->firstOrFail();
        $this->actingAs($cashier)->post(route('billing.adjustments.decide', $pendingAdj), [
            'decision' => 'approved',
        ])->assertForbidden();
        // Manager independently rejects adjustment cleanly
        $this->actingAs($manager)->post(route('billing.adjustments.decide', $pendingAdj), [
            'decision' => 'rejected',
        ])->assertRedirect();
        $this->assertEquals('rejected', $pendingAdj->fresh()->status);

        // Cashier CANNOT independently authorize admission (403)
        $this->actingAs($cashier)->post(route('reception.intakes.decision', $intake), [
            'decision_status' => 'approved',
        ])->assertForbidden();

        // Payment CANNOT be recorded without an active Cashier Shift!
        $this->actingAs($cashier)->post(route('cashier.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 100000,
            'payment_method' => 'cash',
            'payer_name' => 'Baba Hassan',
        ])->assertSessionHasErrors('shift');

        // Cashier opens shift (duplicate active shift blocked!)
        $this->actingAs($cashier)->post(route('cashier.shifts.open'), [
            'centre_id' => $kigMen->id,
            'opening_cash' => 50000,
        ])->assertRedirect();
        $shift = CashierShift::where('cashier_user_id', $cashier->id)->where('status', 'open')->firstOrFail();

        $this->actingAs($cashier)->post(route('cashier.shifts.open'), [
            'centre_id' => $kigMen->id,
            'opening_cash' => 10000,
        ])->assertSessionHasErrors('shift');

        // Overpayment exceeding outstanding balance MUST be rejected
        $this->actingAs($cashier)->post(route('cashier.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => $invoice->balanceDue() + 50000,
            'payment_method' => 'cash',
            'payer_name' => 'Baba Hassan',
        ])->assertSessionHasErrors('amount');

        // Partial payment -> status becomes 'partially_paid' and client stays visible on Cashier unpaid debtors dashboard!
        $this->actingAs($cashier)->post(route('cashier.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 200000,
            'payment_method' => 'mpesa',
            'reference_no' => 'MPESA-UNIQUE-1001',
            'payer_name' => 'Baba Hassan',
        ])->assertRedirect();

        $this->assertEquals('partially_paid', $intake->fresh()->financial_clearance_status);
        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Hassan RehabTest');

        // Duplicate non-cash reference MUST be blocked!
        $this->actingAs($cashier)->post(route('cashier.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 50000,
            'payment_method' => 'mpesa',
            'reference_no' => 'MPESA-UNIQUE-1001',
            'payer_name' => 'Baba Hassan',
        ])->assertSessionHasErrors('reference_no');

        // Pay remaining invoice balance + separate Caution Deposit -> financial status auto-updates to 'fully_paid' & advances to Admission Authorization!
        $remainingInv = $invoice->fresh()->balanceDue();
        $this->actingAs($cashier)->post(route('cashier.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => $remainingInv,
            'payment_method' => 'cash',
            'payer_name' => 'Baba Hassan',
        ])->assertRedirect();

        $this->actingAs($cashier)->post(route('cashier.deposits.receive', $deposit), [
            'amount' => 100000,
            'payment_method' => 'cash',
            'payer_name' => 'Baba Hassan',
        ])->assertRedirect();

        // Verify Caution Deposit is EXCLUDED from ClientPayment revenue ledger!
        $totalRevenuePaid = (float) ClientPayment::where('client_id', $intake->client_id)->sum('amount');
        $this->assertEquals((float) $invoice->fresh()->net_total, $totalRevenuePaid, 'Refundable caution deposit must NEVER be counted as revenue.');
        $this->assertEquals('fully_paid', $intake->fresh()->financial_clearance_status);

        // 5. Verified Authorization Matrix Enforcement on Optional Management Admission Approval:
        // Assistant Supervisor, Assistant Manager, Receptionist, Cashier, Top Director, and Cross-Centre Head Supervisor are BLOCKED (403)!
        foreach ([$asstSup, $asstMgr, $receptionist, $cashier, $director, $mwzSup] as $unauth) {
            $this->actingAs($unauth)->post(route('reception.intakes.decision', $intake), [
                'decision_status' => 'approved',
            ])->assertForbidden();
        }

        // Centre Manager / Head Supervisor (own centre) holds admissions.approve and records decision cleanly
        $this->actingAs($sup)->post(route('reception.intakes.decision', $intake), [
            'decision_status' => 'approved',
            'decision_reason' => 'Clinical & financial clearances verified; approved for 3-month residential care.',
        ])->assertRedirect();
        $this->assertEquals(AdmissionIntake::STAGE_READY_FOR_BED, $intake->fresh()->intake_stage);

        // 6. Room / Bed Allocation SUCCEEDS now that Doctor + Cashier + Admission Authorization ALL passed!
        $this->actingAs($sup)->post(route('admissions.store'), [
            'admission_intake_id' => $intake->id,
            'centre_id' => $kigMen->id,
            'bed_id' => $freeBed->id,
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
        ])->assertRedirect();

        $intake->refresh();
        $this->assertEquals(AdmissionIntake::STAGE_ADMITTED, $intake->intake_stage);
        $this->assertEquals('occupied', $freeBed->fresh()->status);

        // Onboarding confirmation
        $admission = Admission::findOrFail($intake->admission_id);
        $this->actingAs($sup)->post(route('admissions.onboard', $admission))->assertRedirect();
        $this->assertNotNull($admission->fresh()->onboarded_at);

        // 7. Refund Separation of Duties + Shift Verification SoD
        $firstPayment = ClientPayment::where('client_id', $intake->client_id)->firstOrFail();
        $this->actingAs($cashier)->post(route('cashier.refunds.store'), [
            'original_payment_id' => $firstPayment->id,
            'amount' => 25000,
            'payment_method' => 'cash',
            'reason' => 'Overcharged kit adjustment refund.',
        ])->assertRedirect();
        $refund = PaymentRefund::latest('id')->firstOrFail();

        $this->actingAs($cashier)->post(route('cashier.refunds.decide', $refund), [
            'decision' => 'approve',
            'decision_reason' => 'Self-approval attempt.',
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('cashier.refunds.decide', $refund), [
            'decision' => 'approve',
            'decision_reason' => 'Verified independently.',
        ])->assertRedirect();

        $this->actingAs($cashier)->post(route('cashier.refunds.execute', $refund))->assertRedirect();
        $this->assertEquals('executed', $refund->fresh()->status);

        $expectedCash = (float) $shift->fresh()->expectedCashBalance();
        $this->actingAs($cashier)->post(route('cashier.shifts.close', $shift), [
            'counted_cash' => $expectedCash,
            'closing_notes' => 'Exact match.',
        ])->assertRedirect();
        $this->assertEquals('closed_pending_verify', $shift->fresh()->status);

        $this->actingAs($cashier)->post(route('cashier.shifts.verify', $shift), [
            'decision' => 'verify',
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('cashier.shifts.verify', $shift), [
            'decision' => 'verify',
            'reason' => 'Reconciled against bank & cash log.',
        ])->assertRedirect();
        $this->assertEquals('verified', $shift->fresh()->status);

        // Verify Cashier Dashboard, Reports & Approvals Inbox render cleanly with HTTP 200
        $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk();
        $this->actingAs($cashier)->get(route('cashier.reports'))->assertOk();
        $this->actingAs($manager)->get(route('approvals.index'))->assertOk();
        $this->actingAs($sup)->get(route('approvals.index'))->assertOk();
    }

    /**
     * Acceptance Criterion 11:
     * Controlled Emergency Bypass requires Doctor clinical confirmation + Authorized Approver (admissions.approve)
     * with mandatory reason & audit trail, unlocks urgent bed allocation, AND preserves subsequent Cashier settlement.
     */
    public function test_controlled_emergency_bypass_requires_doctor_and_authorized_approver_and_preserves_cashier_settlement(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $receptionist = $this->createUserWithRole('receptionist', $kigMen, 'rec.emg@shms.local');
        $cashier = $this->createUserWithRole('cashier', $kigMen, 'cash.emg@shms.local');
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();

        // 1. Reception triggers Emergency Clinical Alert
        $this->actingAs($receptionist)->post(route('reception.intakes.store'), [
            'submit_action' => 'emergency',
            'centre_id' => $kigMen->id,
            'first_name' => 'Amina',
            'last_name' => 'Crisis',
            'gender' => 'Female',
            'arrival_mode' => 'adult_self_referral',
            'emergency_notes' => 'Severe acute alcohol withdrawal requiring immediate medical stabilization.',
        ])->assertRedirect();
        $emgIntake = AdmissionIntake::latest('id')->firstOrFail();
        $this->assertEquals(AdmissionIntake::STAGE_EMERGENCY_HOLD, $emgIntake->intake_stage);

        // 2. Approver CANNOT authorize emergency bypass BEFORE Doctor confirms acute clinical emergency!
        $this->actingAs($sup)->post(route('approvals.intakes.emergency-bypass', $emgIntake), [
            'emergency_bypass_reason' => 'Trying to bypass before Doctor confirms.',
        ])->assertSessionHasErrors('emergency');

        // Unauthorized roles CANNOT authorize emergency bypass (403)
        foreach ([$receptionist, $cashier, $asstSup] as $unauth) {
            $this->actingAs($unauth)->post(route('approvals.intakes.emergency-bypass', $emgIntake), [
                'emergency_bypass_reason' => 'Unauthorized attempt.',
            ])->assertForbidden();
        }

        // 3. Doctor confirms clinical emergency and records Section R stabilization clearance
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $emgIntake), [
            'clearance_status' => 'detox_supervision',
            'clearance_summary' => 'Confirmed acute withdrawal — requires immediate supervised detox bed.',
        ])->assertRedirect();

        $emgIntake->refresh();
        $this->assertEquals($doctor->id, $emgIntake->emergency_doctor_confirmed_by);

        // 4. Authorized Admission Approver grants Controlled Emergency Bypass with mandatory reason
        $this->actingAs($sup)->post(route('approvals.intakes.emergency-bypass', $emgIntake), [
            'emergency_bypass_reason' => 'Family travelling from Dodoma; urgent medical stabilization bed authorized pending payment.',
        ])->assertRedirect();

        $emgIntake->refresh();
        $this->assertTrue($emgIntake->hasValidEmergencyBypass());
        $this->assertEquals(AdmissionIntake::STAGE_READY_FOR_BED, $emgIntake->intake_stage);
        $this->assertEquals('unpaid', $emgIntake->financial_clearance_status, 'Emergency bypass must NEVER falsify financial clearance.');

        // 5. Urgent Bed Allocation now succeeds while Cashier dashboard STILL lists the case for post-stabilization settlement!
        $freeBed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->firstOrFail();
        $this->actingAs($sup)->post(route('admissions.store'), [
            'admission_intake_id' => $emgIntake->id,
            'centre_id' => $kigMen->id,
            'bed_id' => $freeBed->id,
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
        ])->assertRedirect();

        $this->assertEquals(AdmissionIntake::STAGE_ADMITTED, $emgIntake->fresh()->intake_stage);

        // Cashier sees the emergency-bypassed admission on Cashier Dashboard for post-stabilization invoicing & settlement!
        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee($emgIntake->intake_ref)
            ->assertSee('EMERGENCY BYPASS');

        // Audit trail permanently records the controlled emergency bypass
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'intake.emergency_bypass_authorized',
            'auditable_id' => $emgIntake->id,
            'user_id' => $sup->id,
        ]);
    }
}
