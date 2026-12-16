<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Client;
use App\Models\ResidentVisitPass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShmsPhaseFourOpsAndPocketMoneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_90_day_probation_visitor_and_overnight_pass_rules(): void
    {
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $admission = Admission::where('client_id', $client->id)->where('admission_status', 'active')->firstOrFail();
        $this->assertTrue($admission->isInProbation());

        $asstSup = User::where('email', 'asst.sup@shms.local')->firstOrFail();
        $headSup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();

        // Assistant supervisor cannot unilaterally approve a 90-day probation visit
        $this->actingAs($asstSup)->post(route('operations.visitors.store'), [
            'admission_id' => $admission->id,
            'entry_type' => 'visitor',
            'visitor_or_escort_name' => 'Brother Ali',
            'relationship' => 'Brother',
            'contraband_cleared' => '1',
        ])->assertForbidden();

        // Head supervisor cannot approve an OVERNIGHT pass during first 90 days without explicit override reason
        $this->actingAs($headSup)->post(route('operations.visitors.store'), [
            'admission_id' => $admission->id,
            'entry_type' => 'home_pass',
            'visitor_or_escort_name' => 'Mama Juma',
            'relationship' => 'Mother',
            'is_overnight' => '1',
            'contraband_cleared' => '1',
        ])->assertSessionHasErrors('override_reason');

        // Head supervisor WITH explicit probation override reason logs pass cleanly
        $this->actingAs($headSup)->post(route('operations.visitors.store'), [
            'admission_id' => $admission->id,
            'entry_type' => 'home_pass',
            'visitor_or_escort_name' => 'Mama Juma',
            'relationship' => 'Mother',
            'is_overnight' => '1',
            'contraband_cleared' => '1',
            'probation_override_approved' => '1',
            'override_reason' => 'Escorted hospital dental procedure overnight',
        ])->assertRedirect();

        $pass = ResidentVisitPass::where('admission_id', $admission->id)->firstOrFail();
        $this->assertEquals('active', $pass->status);
        $this->assertTrue($pass->is_overnight);

        // Complete return
        $this->actingAs($asstSup)->post(route('operations.visitors.complete', $pass))->assertRedirect();
        $pass->refresh();
        $this->assertEquals('completed', $pass->status);
        $this->assertNotNull($pass->ended_at);
    }

    public function test_accountant_manages_client_pocket_money_trust_and_blocks_overdrafts(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();

        // Deposit 50,000 TZS pocket money
        $this->actingAs($accountant)->post(route('billing.pocket.store', $client), [
            'txn_type' => 'deposit',
            'amount' => 50000,
            'description' => 'Family pocket money deposit',
            'reference_no' => 'MP-PKT-001',
        ])->assertRedirect();

        $this->assertEquals(50000.0, $client->fresh()->pocketMoneyBalance());

        // Spend 15,000 TZS on toiletries
        $this->actingAs($accountant)->post(route('billing.pocket.store', $client), [
            'txn_type' => 'spend',
            'amount' => 15000,
            'description' => 'Soap, toothpaste & haircut',
        ])->assertRedirect();

        $this->assertEquals(35000.0, $client->fresh()->pocketMoneyBalance());

        // Overdraft (> 35,000) is rejected
        $this->actingAs($accountant)->post(route('billing.pocket.store', $client), [
            'txn_type' => 'spend',
            'amount' => 40000,
            'description' => 'Excessive spend attempt',
        ])->assertSessionHasErrors('amount');

        $this->assertEquals(35000.0, $client->fresh()->pocketMoneyBalance());

        // Program Manager sees Residents Awaiting Treatment Plan (ITP) worklist on Dashboard
        $this->actingAs($programMgr)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Residents Awaiting Treatment Plan (ITP)');
    }
}
