<?php

namespace Tests\Feature;

use App\Models\BudgetCode;
use App\Models\PartyRegistration;
use App\Models\RangeLocation;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Party validation (PAN / GSTIN / mobile / Aadhaar) and the "needs recalculation" cascade when a party's percentages change. */
class PartyChecksTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        RangeLocation::create(['range_id' => $this->range->id, 'round' => 'R1', 'beat' => 'B1', 'place' => 'P1']);
        RangeLocation::create(['range_id' => $this->division->id, 'round' => 'R1', 'beat' => 'B1', 'place' => 'Division yard']);
        $b = BudgetCode::create(['budget_code' => 'A3', 'scheme' => 'S', 'object_class' => 'Class-2', 'payment_mode' => 'IFMS']);
        DB::table('allotments_to_range')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->range->id, 'budget_code_id' => $b->id, 'amount' => 1000000]);
    }

    private function party(array $over = []): array
    {
        return array_merge(['party_code' => 'P1', 'round' => 'R1', 'party_name' => 'Test Party', 'bank_name' => 'State Bank of India', 'account_no' => '0012345678', 'ifsc' => 'SBIN0001234', 'branch' => 'Himatnagar', 'party_status' => 'Active', 'approved_percent' => 90], $over);
    }

    private function save(array $over = [])
    {
        return $this->actingAs($this->range)->postJson(route('finance.registration.party.store'), $this->party($over));
    }

    public function test_pan_gstin_mobile_and_aadhaar_formats_are_checked(): void
    {
        $this->save(['pan_card_no' => 'ABCDE1234'])->assertJsonValidationErrors('pan_card_no');
        $this->save(['gst_no' => '123'])->assertJsonValidationErrors('gst_no');
        $this->save(['party_mobile_no' => '+919876543210'])->assertJsonValidationErrors('party_mobile_no');
        $this->save(['party_mobile_no' => '9876543210', 'party_aadhaar_no' => '1234'])->assertJsonValidationErrors('party_aadhaar_no');
        $this->save(['pan_card_no' => 'abcde1234f', 'gst_no' => '24abcde1234f1z5', 'party_mobile_no' => '9876543210', 'party_aadhaar_no' => '123456789012'])->assertOk();
        $this->assertSame('ABCDE1234F', PartyRegistration::firstOrFail()->pan_card_no);
    }

    public function test_division_can_create_and_manage_registrations_under_its_own_unit_id(): void
    {
        $this->actingAs($this->division)->get(route('finance.registration.parties.index'))->assertOk();
        $this->actingAs($this->division)->get(route('finance.registration.party'))->assertOk();
        $this->actingAs($this->division)->get(route('finance.registration.wl-beneficiaries.create'))->assertOk();
        $this->actingAs($this->division)->get(route('finance.registration.sf-beneficiaries.create'))->assertOk();
        $this->actingAs($this->division)->postJson(route('finance.registration.party.store'), $this->party(['party_code' => 'DIV-P1']))->assertOk();
        $this->assertDatabaseHas('party_registrations', ['range_id' => $this->division->id, 'party_code' => 'DIV-P1']);

        $this->actingAs($this->division)->post(route('finance.registration.wl-beneficiaries.store'), [
            'wl_bene_code' => 'DIV-WL1', 'round' => 'R1', 'beat' => 'B1', 'yojana_name' => 'Open Well', 'full_name' => 'Division Beneficiary', 'party_status' => 'Active',
        ])->assertRedirect();
        $this->assertDatabaseHas('wl_beneficiaries', ['range_id' => $this->division->id, 'wl_bene_code' => 'DIV-WL1']);

        $this->actingAs($this->division)->post(route('finance.registration.sf-beneficiaries.store'), [
            'sf_bene_code' => 'DIV-SF1', 'round' => 'R1', 'beat' => 'B1', 'yojana_name' => 'DCP Nursery', 'full_name' => 'Division Beneficiary', 'party_status' => 'Active',
        ])->assertRedirect();
        $this->assertDatabaseHas('sf_beneficiaries', ['range_id' => $this->division->id, 'sf_bene_code' => 'DIV-SF1']);

        $this->save()->assertOk();
        $rangeParty = PartyRegistration::where('range_id', $this->range->id)->firstOrFail();
        $this->actingAs($this->division)->get(route('finance.registration.party.edit', $rangeParty))->assertForbidden();
    }

    public function test_gstin_is_required_when_sgst_or_cgst_is_deducted(): void
    {
        $this->save(['deduction_sgst' => 1])->assertJsonValidationErrors('gst_no');
        $this->save(['deduction_cgst' => 1, 'gst_no' => '24ABCDE1234F1Z5'])->assertOk();
    }

    private function voucher(array $over = []): Voucher
    {
        static $n = 0;
        $n++;

        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry',
            'serial_number' => $n, 'budget_code' => 'A3', 'party_code' => 'P1', 'party_name' => 'Test Party', 'entry_month' => 'Jun', 'sub_total' => 1000, 'payable_total_amount' => 900,
            'approved_percent' => 90, 'total_deduction' => 0, 'net_amount' => 900, 'payment_mode' => 'IFMS', 'received_at_division' => 'Received'], $over));
    }

    public function test_changing_a_percentage_flags_only_the_unadvised_vouchers_of_that_party(): void
    {
        $this->save()->assertOk();
        $party = PartyRegistration::firstOrFail();
        $open = $this->voucher();
        $advised = $this->voucher(['advice_no' => 7]);
        $other = $this->voucher(['party_code' => 'P2']);

        $this->actingAs($this->range)->putJson(route('finance.registration.party.update', $party), $this->party(['party_name' => 'Renamed']))->assertOk();
        $this->assertFalse((bool) $open->fresh()->needs_recalculation, 'a rename does not change any figure');

        $this->actingAs($this->range)->putJson(route('finance.registration.party.update', $party), $this->party(['approved_percent' => 80]))->assertOk()->assertJsonFragment(['message' => "Party details updated successfully. 1 un-advised voucher(s) of this party are marked 'needs recalculation' - open and re-save them before they go into an advice."]);
        $this->assertTrue((bool) $open->fresh()->needs_recalculation);
        $this->assertFalse((bool) $advised->fresh()->needs_recalculation, 'advised vouchers are never altered');
        $this->assertFalse((bool) $other->fresh()->needs_recalculation);
    }

    public function test_a_flagged_voucher_cannot_go_into_an_advice_until_the_range_re_saves_it(): void
    {
        $this->save()->assertOk();
        $v = $this->voucher(['needs_recalculation' => true, 'scheme' => 'S', 'class' => 'Class-2']);
        DB::table('lc_entries')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'serial_number' => 1, 'scheme' => 'S', 'class' => 'Class-2', 'entry_date' => '2026-04-10', 'amount' => 100000]);

        $this->actingAs($this->division)->post(route('division.advices.store'), ['voucher_ids' => [$v->id], 'bill_type' => 'Simple Receipt', 'advice_date' => '2026-06-01', 'bill_order_outward_no' => '1'])->assertStatus(422);
        $this->assertNull($v->fresh()->advice_no);

        // the Division had already received it, yet the range may still open it to re-save; the party's current % must be applied
        $this->actingAs($this->range)->get(route('finance.tender-entries.edit', $v))->assertOk()->assertSee('Needs recalculation');
        $payload = ['v' => ['entry_month' => 'Jun', 'budget_code' => 'A3', 'party_code' => 'P1', 'party_name' => 'Test Party', 'approved_percent' => 70], 'items' => [['description' => 'Work', 'amount' => 1000]]];
        $this->actingAs($this->range)->put(route('finance.tender-entries.update', $v), $payload)->assertSessionHasErrors('v.approved_percent');
        $payload['v']['approved_percent'] = 90;
        $this->actingAs($this->range)->put(route('finance.tender-entries.update', $v), $payload)->assertRedirect();
        $this->assertFalse((bool) $v->fresh()->needs_recalculation);
    }

    public function test_bank_details_are_required_except_for_party_cheque_and_dd(): void
    {
        $post = fn (array $o) => $this->actingAs($this->range)->postJson(route('finance.registration.party.store'), $this->party($o));
        $post(['account_no' => '', 'ifsc' => '', 'branch' => ''])->assertStatus(422)->assertJsonValidationErrors(['account_no', 'ifsc', 'branch']);
        $post(['ifsc' => 'BADCODE'])->assertStatus(422)->assertJsonValidationErrors('ifsc');
        $post(['account_no' => str_repeat('1', 31)])->assertStatus(422)->assertJsonValidationErrors('account_no');
        $post(['ifsc' => 'sbin 0001234'])->assertOk();   // spaces and case are tidied before checking
        foreach (['Party Cheque', 'D.D.'] as $i => $special) {
            $post(['party_code' => "S$i", 'bank_name' => $special, 'account_no' => '', 'ifsc' => '', 'branch' => ''])->assertOk();
        }
    }

    public function test_an_existing_ifsc_is_not_rechecked_on_update_but_a_new_one_is(): void
    {
        $id = $this->actingAs($this->range)->postJson(route('finance.registration.party.store'), $this->party())->assertOk()->json('party.id') ?? \App\Models\PartyRegistration::value('id');
        \App\Models\PartyRegistration::whereKey($id)->update(['ifsc' => 'SBIN001100']);   // an old record with a mistyped IFSC
        $put = fn (array $o) => $this->actingAs($this->range)->putJson(route('finance.registration.party.update', $id), $this->party($o));
        $put(['ifsc' => 'SBIN001100', 'party_name' => 'Renamed'])->assertOk();
        $put(['ifsc' => 'SBIN00110X'])->assertStatus(422)->assertJsonValidationErrors('ifsc');
    }
}
