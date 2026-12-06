<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpecGapsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $r1;

    private User $r2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->r1 = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->r2 = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $this->division->id]);
    }

    private function voucher(User $range, array $over = []): Voucher
    {
        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'range_name' => $range->name, 'entry_type' => 'Tender Entry', 'serial_number' => Voucher::count() + 1,
            'budget_code' => 'A1', 'party_code' => 'P', 'party_name' => 'Party', 'scheme' => 'S1', 'payable_total_amount' => 100, 'net_amount' => 100], $over));
    }

    public function test_acf_verifies_only_vouchers_of_assigned_ranges(): void
    {
        $this->actingAs($this->division)->post(route('division-settings.acf.store'), ['name' => 'ACF One', 'username' => 'acf1', 'password' => 'secret1', 'password_confirmation' => 'secret1'])->assertRedirect();
        $acf = User::where('username', 'acf1')->first();
        $this->assertSame('acf', $acf->role);
        $this->actingAs($this->division)->put(route('division-settings.ranges'), ['ranges' => [$this->r1->id => ['acf_user_id' => $acf->id, 'rfo_email' => 'rfo@example.org', 'rfo_mobile' => '9876543210', 'acf_jurisdiction' => 'North'], $this->r2->id => ['acf_user_id' => '']]])->assertRedirect();
        $this->assertSame([$acf->id, 'North', '9876543210'], [$this->r1->fresh()->acf_user_id, $this->r1->fresh()->acf_jurisdiction, $this->r1->fresh()->rfo_mobile]);

        $mine = $this->voucher($this->r1);
        $other = $this->voucher($this->r2);
        $second = $this->voucher($this->r1);
        $this->actingAs($acf)->get(route('dashboard'))->assertRedirect(route('acf.index'));
        $this->actingAs($acf)->get(route('acf.index'))->assertOk()->assertSee('Idar')->assertDontSee('Modasa');
        $this->actingAs($acf)->get(route('vouchers.show', $other))->assertForbidden();
        $this->actingAs($acf)->get(route('registers.index', 'sor'))->assertRedirect(route('acf.index'));   // nothing else is open to an ACF

        $this->actingAs($acf)->post(route('acf.approve'), ['ids' => [$mine->id, $other->id]])->assertRedirect();
        $this->assertNotNull($mine->fresh()->approved_by_acf);
        $this->assertNull($other->fresh()->approved_by_acf);   // not its range
        $this->actingAs($acf)->post(route('acf.reject', $second), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($acf)->post(route('acf.reject', $second), ['reason' => 'Bill missing'])->assertRedirect();
        $this->assertSame('Bill missing', $second->fresh()->rejected_reason);
        $this->actingAs($acf)->post(route('acf.reject', $other), ['reason' => 'x'])->assertNotFound();
        $this->actingAs($this->r1)->get(route('acf.index'))->assertForbidden();
    }

    public function test_bt_bill_entry_is_a_sixth_entry_type(): void
    {
        $this->actingAs($this->r1)->get(route('finance.bt-bill-entries.create'))->assertOk()->assertSee('B.T. Bill Entry');
        DB::table('budget_codes')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'budget_code' => 'A3', 'scheme' => 'S', 'object_class' => 'C', 'model' => 'M']);
        DB::table('allotments_to_range')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->r1->id,
            'budget_code_id' => DB::table('budget_codes')->value('id'), 'amount' => 100000, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->r1)->post(route('finance.bt-bill-entries.store'), ['v' => ['entry_month' => 'Jun', 'budget_code' => 'A3', 'party_code' => 'P1', 'party_name' => 'Party', 'approved_percent' => 100],
            'items' => [['description' => 'Work', 'quantity' => 2, 'rate' => 50]]])->assertRedirect();
        $this->assertSame('B.T. Bill Entry', Voucher::first()->entry_type);
        $this->actingAs($this->r1)->get(route('vouchers.index', ['entry_type' => 'B.T. Bill Entry']))->assertOk()->assertSee('B.T. Bill Entry');
    }

    public function test_districts_and_talukas_with_used_name_locks(): void
    {
        $this->actingAs($this->division)->post(route('districts.store'), ['name' => 'Arvalli', 'district_code' => '31'])->assertRedirect();
        $this->actingAs($this->division)->post(route('districts.store'), ['name' => 'Arvalli'])->assertSessionHasErrors('name');
        $did = DB::table('districts')->value('id');
        $this->actingAs($this->division)->post(route('talukas.store'), ['district_id' => $did, 'name' => 'Modasa', 'taluka_code' => '3101'])->assertRedirect();
        $this->actingAs($this->division)->post(route('talukas.store'), ['district_id' => $did, 'name' => 'Modasa'])->assertSessionHasErrors('name');
        $this->actingAs($this->division)->delete(route('districts.destroy', $did))->assertSessionHasErrors('delete');   // still has a taluka
        $this->voucher($this->r1, ['district' => 'Arvalli', 'taluka' => 'Modasa']);
        $tid = DB::table('talukas')->value('id');
        $this->actingAs($this->division)->put(route('talukas.update', $tid), ['name' => 'Modasa 2', 'taluka_code' => '3101'])->assertSessionHasErrors('name');   // used on a voucher
        $this->actingAs($this->division)->delete(route('talukas.destroy', $tid))->assertSessionHasErrors('delete');
        $this->actingAs($this->division)->get(route('districts.index'))->assertOk()->assertSee('Modasa');
        $this->actingAs($this->r1)->get(route('districts.index'))->assertForbidden();
    }

    public function test_scheme_groups_create_extend_replace_deactivate(): void
    {
        foreach (['S1', 'S2', 'S3'] as $i => $s) {
            $this->voucher($this->r1, ['scheme' => $s]);
        }
        $fy = CurrentFinancialYear::id();
        $this->actingAs($this->division)->post(route('scheme-groups.store'), ['name' => 'G', 'schemes' => ['S1']])->assertSessionHasErrors('schemes');   // needs two
        $this->actingAs($this->division)->post(route('scheme-groups.store'), ['name' => 'G', 'schemes' => ['S1', 'S2']])->assertRedirect();
        $id = DB::table('division_scheme_groups')->value('id');
        $this->actingAs($this->division)->post(route('scheme-groups.store'), ['name' => 'H', 'schemes' => ['S2', 'S3']])->assertSessionHasErrors('schemes');   // S2 is already grouped
        $this->actingAs($this->division)->put(route('scheme-groups.update', $id), ['action' => 'extend', 'schemes' => ['S3']])->assertRedirect();
        $this->assertSame(['S1', 'S2', 'S3'], json_decode(DB::table('division_scheme_groups')->value('schemes'), true));
        $this->actingAs($this->division)->put(route('scheme-groups.update', $id), ['action' => 'replace', 'schemes' => ['S1', 'S3']])->assertRedirect();
        $this->assertSame(['S1', 'S3'], json_decode(DB::table('division_scheme_groups')->value('schemes'), true));
        $this->actingAs($this->division)->put(route('scheme-groups.update', $id), ['action' => 'deactivate'])->assertRedirect();
        $this->assertEquals(0, DB::table('division_scheme_groups')->value('is_active'));
        $this->actingAs($this->division)->post(route('scheme-groups.store'), ['name' => 'H', 'schemes' => ['S1', 'S3']])->assertRedirect();   // free again once deactivated
        $this->actingAs($this->division)->put(route('scheme-groups.update', $id), ['action' => 'activate'])->assertSessionHasErrors('schemes');
        $this->assertSame(['created', 'extended', 'replaced', 'deactivate', 'created'], DB::table('register_changes')->where('register_key', 'scheme-group')->orderBy('id')->pluck('action')->all());
        $this->actingAs($this->division)->get(route('scheme-groups.index'))->assertOk()->assertSee('Inactive');
    }

    public function test_division_settings_are_validated_and_kept_in_step_with_office_order_settings(): void
    {
        $this->actingAs($this->division)->put(route('division-settings.update'), ['division_name' => 'SF Test', 'short_code' => 'ABCD'])->assertSessionHasErrors('short_code');
        $this->actingAs($this->division)->put(route('division-settings.update'), ['division_name' => 'SF Test', 'accountant_mobile' => '123'])->assertSessionHasErrors('accountant_mobile');
        $this->actingAs($this->division)->put(route('division-settings.update'), ['division_name' => 'SF Test', 'short_code' => 'sfs', 'forestry_type' => 'Social Forestry', 'accountant_name' => 'A. Patel',
            'accountant_mobile' => '9876543210', 'dcf_stamp_text' => 'DCF Stamp', 'remitter_account_no' => '123456', 'official_email' => 'office@example.org'])->assertRedirect();
        $row = DB::table('division_settings')->first();
        $this->assertSame(['SFS', 'Social Forestry'], [$row->short_code, $row->forestry_type]);
        $o = DB::table('office_order_settings')->where('user_id', $this->division->id)->first();
        $this->assertSame(['A. Patel', '9876543210', 'DCF Stamp', '123456'], [$o->accountant_name, $o->accountant_mobile, $o->dcf_stamp_text, $o->remitter_account_no]);
        $this->actingAs($this->division)->get(route('division-settings.index'))->assertOk()->assertSee('SF Test');
        $this->actingAs($this->r1)->get(route('division-settings.index'))->assertForbidden();
    }

    private function tenderParty(array $over = []): int
    {
        return DB::table('division_tender_parties')->insertGetId(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => null, 'serial_number' => DB::table('division_tender_parties')->count() + 1,
            'tender_code' => 'TN01-2026', 'party_code' => 'TN01-2026/1', 'party_name' => 'Alpha Tender Co', 'approved_percent' => 100, 'tds' => 2, 'party_status' => 'Active', 'created_at' => now(), 'updated_at' => now()], $over));
    }

    public function test_tender_entry_offers_the_divisions_active_tender_parties_in_scope(): void
    {
        $this->tenderParty();
        $this->tenderParty(['party_code' => 'TN01-2026/2', 'party_name' => 'Own Range Co', 'range_id' => $this->r1->id]);
        $this->tenderParty(['party_code' => 'TN01-2026/3', 'party_name' => 'Other Range Co', 'range_id' => $this->r2->id]);
        $this->tenderParty(['party_code' => 'TN01-2026/4', 'party_name' => 'Gone Co', 'party_status' => 'Deactive']);
        $page = $this->actingAs($this->r1)->get(route('finance.tender-entries.create'))->assertOk();
        $page->assertSee('Alpha Tender Co')->assertSee('Own Range Co')->assertDontSee('Other Range Co')->assertDontSee('Gone Co')->assertSee('TN01-2026')->assertSee('Allotment left');
        $this->actingAs($this->r1)->get(route('finance.free-entries.create'))->assertOk()->assertDontSee('Alpha Tender Co');   // other entry types keep the range's own register
    }

    public function test_a_tender_entry_cannot_use_an_inactive_party_or_one_of_another_range(): void
    {
        DB::table('budget_codes')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'budget_code' => 'A3', 'scheme' => 'S', 'object_class' => 'C', 'model' => 'M']);
        DB::table('allotments_to_range')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->r1->id, 'budget_code_id' => DB::table('budget_codes')->value('id'), 'amount' => 100000, 'created_at' => now(), 'updated_at' => now()]);
        $this->tenderParty(['party_code' => 'T/GONE', 'party_status' => 'Deactive']);
        $this->tenderParty(['party_code' => 'T/OTHER', 'range_id' => $this->r2->id]);
        $this->tenderParty(['party_code' => 'T/OK']);
        $post = fn ($code) => $this->actingAs($this->r1)->post(route('finance.tender-entries.store'), ['v' => ['entry_month' => 'Jun', 'budget_code' => 'A3', 'party_code' => $code, 'party_name' => 'X', 'approved_percent' => 100], 'items' => [['description' => 'W', 'quantity' => 1, 'rate' => 10]]]);
        $post('T/GONE')->assertSessionHasErrors('v.party_code');
        $post('T/OTHER')->assertSessionHasErrors('v.party_code');
        $post('T/OK')->assertRedirect();
        $post('UNKNOWN/1')->assertRedirect();   // a code the register does not know is not blocked
        $this->assertSame(2, Voucher::count());
    }

    public function test_voucher_form_helpers_report_the_remaining_party_limit(): void
    {
        $this->voucher($this->r1, ['party_code' => 'P1', 'payable_total_amount' => 300]);
        $mine = $this->voucher($this->r1, ['party_code' => 'P1', 'payable_total_amount' => 200]);
        $this->actingAs($this->r1)->getJson(route('finance.party-limit', ['code' => 'P1']))->assertOk()->assertJson(['limited' => false]);
        DB::table('party_limit_settings')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'default_limit' => 1000]);
        $this->actingAs($this->r1)->getJson(route('finance.party-limit', ['code' => 'P1']))->assertJson(['limited' => true, 'limit' => 1000, 'used' => 500, 'remaining' => 500]);
        $this->actingAs($this->r1)->getJson(route('finance.party-limit', ['code' => 'P1', 'voucher' => $mine->id]))->assertJson(['used' => 300, 'remaining' => 700]);   // the voucher being edited is not counted
        $this->actingAs($this->r2)->getJson(route('finance.party-limit', ['code' => 'P1']))->assertJson(['used' => 500]);   // the limit is the Division's: all its ranges together
    }

    public function test_d_wager_salary_form_has_the_pay_structure_panel_and_the_registers_cpf_details(): void
    {
        DB::table('d_wagers')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->r1->id, 'range_name' => 'Idar', 'd_wager_code' => 'DW1/1', 'd_wager_name' => 'Test Wager', 'cpf_percent' => 10, 'cpf_no' => '2018110006500002', 'gpf_percent' => '10']);
        $this->actingAs($this->r1)->get(route('finance.d-wager-salary-entries.create'))->assertOk()->assertSee('Salary calculation')->assertSee('D.A. %')->assertSee('HRA %')->assertSee('Medical allowance')
            ->assertSee('"cpf_pct":', false)->assertSee('2018110006500002');
        $this->actingAs($this->r1)->get(route('finance.free-entries.create'))->assertOk()->assertDontSee('Salary calculation');
        $this->actingAs($this->r1)->get(route('finance.d-wager-arrears-entries.create'))->assertOk()->assertDontSee('Salary calculation');
    }

    public function test_order_numbers_remarks_and_active_flags_are_kept(): void
    {
        $fy = CurrentFinancialYear::id();
        $this->actingAs($this->division)->post(route('division.lc-entries.store'), ['scheme' => 'S', 'class' => 'C', 'entry_date' => '2026-06-01', 'amount' => 500, 'lc_order_no' => 'LC/12', 'remarks' => 'first'])->assertRedirect();
        $lc = DB::table('lc_entries')->first();
        $this->assertSame(['LC/12', 'first', $this->division->id], [$lc->lc_order_no, $lc->remarks, (int) $lc->created_by]);

        DB::table('budget_codes')->insert(['financial_year_id' => $fy, 'budget_code' => 'A3', 'scheme' => 'S', 'object_class' => 'C', 'model' => 'M']);
        $this->actingAs($this->division)->post(route('division.allotments-from-circle.store'), ['budget_code' => 'A3', 'allotment_date' => '2026-06-01', 'rate' => 1, 'target' => 10, 'allotment' => 5000, 'order_no' => 'CIR/7', 'remarks' => 'initial'])->assertRedirect();
        $this->assertSame(['CIR/7', 'initial'], [DB::table('allotments_from_circle')->value('order_no'), DB::table('allotments_from_circle')->value('remarks')]);
        $codeId = DB::table('budget_codes')->value('id');
        $this->actingAs($this->division)->post(route('division.allotments-to-range.store'), ['budget_code_id' => $codeId, 'order_no' => 'RNG/3', 'allocations' => [['range_id' => $this->r1->id, 'target' => 5, 'allotment' => 1000]]])->assertRedirect();
        $this->assertSame('RNG/3', DB::table('allotments_to_range')->value('order_no'));

        // an inactive vehicle / D.Wager is no longer offered on the voucher form (a vehicle already on the voucher stays)
        DB::table('vehicles')->insert(['range_id' => $this->r1->id, 'vehicle_model_name' => 'Bolero', 'vehicle_no' => 'GJ-09-AB-1111', 'is_active' => true]);
        DB::table('vehicles')->insert(['range_id' => $this->r1->id, 'vehicle_model_name' => 'Old Jeep', 'vehicle_no' => 'GJ-09-AB-2222', 'is_active' => false]);
        DB::table('d_wagers')->insert(['financial_year_id' => $fy, 'range_id' => $this->r1->id, 'range_name' => 'Idar', 'd_wager_code' => 'DW9/1', 'd_wager_name' => 'Active One', 'is_active' => true]);
        DB::table('d_wagers')->insert(['financial_year_id' => $fy, 'range_id' => $this->r1->id, 'range_name' => 'Idar', 'd_wager_code' => 'DW9/2', 'd_wager_name' => 'Left Service', 'is_active' => false]);
        $page = $this->actingAs($this->r1)->get(route('finance.d-wager-salary-entries.create'))->assertOk();
        $page->assertSee('GJ-09-AB-1111')->assertDontSee('GJ-09-AB-2222')->assertSee('Active One')->assertDontSee('Left Service');
        $vid = DB::table('vehicles')->where('vehicle_no', 'GJ-09-AB-2222')->value('id');
        $this->actingAs($this->r1)->put(route('vehicles.update', $vid), ['vehicle_model_name' => 'Old Jeep', 'vehicle_no' => 'GJ-09-AB-2222', 'is_active' => 1])->assertRedirect();
        $this->assertEquals(1, DB::table('vehicles')->where('id', $vid)->value('is_active'));

        // the D.Wager register edit form carries the Active tick
        $this->actingAs($this->r1)->get(route('registers.create', 'd-wagers'))->assertOk()->assertSee('Active');
        $id = DB::table('d_wagers')->where('d_wager_code', 'DW9/2')->value('id');
        $this->actingAs($this->r1)->put(route('registers.update', ['d-wagers', $id]), ['d_wager_code' => 'DW9/2', 'd_wager_name' => 'Left Service', 'is_active' => '1'])->assertRedirect();
        $this->assertEquals(1, DB::table('d_wagers')->where('id', $id)->value('is_active'));
    }
}
