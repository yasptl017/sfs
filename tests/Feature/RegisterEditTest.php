<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegisterEditTest extends TestCase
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

    private function fy(): int
    {
        return CurrentFinancialYear::id();
    }

    public function test_add_edit_delete_a_deduction_cheque_and_every_step_is_logged(): void
    {
        $this->actingAs($this->division)->get(route('registers.create', 'deduction-cheques'))->assertOk()->assertSee('Advice month');
        $this->actingAs($this->division)->post(route('registers.store', 'deduction-cheques'), ['advice_month' => 'Nov', 'advice_no' => 5001, 'amount' => '1250.50', 'cheque_no' => '000123', 'payee' => 'RBI'])->assertRedirect(route('registers.index', 'deduction-cheques'));
        $row = DB::table('deduction_cheques')->first();
        $this->assertEquals([$this->fy(), 'Nov', 5001, 1250.5, '000123'], [$row->financial_year_id, $row->advice_month, $row->advice_no, $row->amount, $row->cheque_no]);

        $this->actingAs($this->division)->get(route('registers.index', 'deduction-cheques'))->assertOk()->assertSee('Edit')->assertSee('RBI');
        $this->actingAs($this->division)->put(route('registers.update', ['deduction-cheques', $row->id]), ['advice_month' => 'Nov', 'advice_no' => 5001, 'amount' => '1300', 'cheque_no' => '000123'])->assertRedirect();
        $this->assertEquals(1300, DB::table('deduction_cheques')->value('amount'));

        $this->actingAs($this->division)->delete(route('registers.destroy', ['deduction-cheques', $row->id]))->assertRedirect(route('registers.index', 'deduction-cheques'));
        $this->assertSame(0, DB::table('deduction_cheques')->count());
        $this->assertSame(['created', 'updated', 'deleted'], DB::table('register_changes')->orderBy('id')->pluck('action')->all());
    }

    public function test_required_fields_and_formats_are_checked(): void
    {
        $this->actingAs($this->division)->post(route('registers.store', 'deduction-cheques'), ['advice_month' => '', 'amount' => '-5'])->assertSessionHasErrors(['advice_month', 'advice_no', 'amount']);
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wagers'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'Ramesh', 'pan_card_no' => 'BAD', 'ifsc' => 'XX'])->assertSessionHasErrors(['pan_card_no', 'ifsc']);
        $this->assertSame(0, DB::table('d_wagers')->count());
    }

    public function test_range_login_saves_only_its_own_rows_and_cannot_touch_others(): void
    {
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wagers'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'Ramesh', 'pan_card_no' => 'abcde1234f', 'range_id' => $this->r2->id])->assertRedirect();
        $own = DB::table('d_wagers')->first();
        $this->assertSame([$this->r1->id, 'Idar', 'ABCDE1234F'], [$own->range_id, $own->range_name, $own->pan_card_no]);   // forced to its own office, PAN upper-cased
        $this->assertSame(1, (int) $own->serial_number);

        $other = DB::table('d_wagers')->insertGetId(['financial_year_id' => $this->fy(), 'range_id' => $this->r2->id, 'range_name' => 'Modasa', 'd_wager_code' => 'DW9', 'd_wager_name' => 'Other']);
        $this->actingAs($this->r1)->get(route('registers.edit', ['d-wagers', $other]))->assertNotFound();
        $this->actingAs($this->r1)->put(route('registers.update', ['d-wagers', $other]), ['d_wager_code' => 'DW9', 'd_wager_name' => 'Hacked'])->assertNotFound();
        $this->actingAs($this->r1)->delete(route('registers.destroy', ['d-wagers', $other]))->assertNotFound();
        $this->assertSame('Other', DB::table('d_wagers')->where('id', $other)->value('d_wager_name'));
        // the Edit link is not offered on another office's row
        $this->actingAs($this->r1)->get(route('registers.index', 'd-wagers'))->assertDontSee(route('registers.edit', ['d-wagers', $other]), false)->assertSee(route('registers.edit', ['d-wagers', $own->id]), false);
    }

    public function test_duplicate_code_is_refused(): void
    {
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wagers'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'A']);
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wagers'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'B'])->assertSessionHasErrors('d_wager_code');
        $this->assertSame(1, DB::table('d_wagers')->count());
    }

    public function test_roles_that_may_not_edit_are_blocked(): void
    {
        $this->actingAs($this->r1)->get(route('registers.create', 'sor'))->assertForbidden();
        $this->actingAs($this->r1)->post(route('registers.store', 'deduction-cheques'), ['advice_month' => 'Nov', 'advice_no' => 1, 'amount' => 1])->assertForbidden();
        $this->actingAs($this->division)->get(route('registers.create', 'budget-position'))->assertNotFound();   // calculated register: no direct editing
        $this->actingAs($this->division)->get(route('registers.create', 'parties'))->assertNotFound();           // has its own screen
        $this->actingAs($this->division)->get(route('registers.index', 'parties'))->assertOk()->assertDontSee('Manage parties');   // that screen is for range logins only
        $this->actingAs($this->r1)->get(route('registers.index', 'parties'))->assertOk()->assertSee('Manage parties');
    }

    public function test_sor_item_rates_and_code_lock(): void
    {
        $this->actingAs($this->division)->post(route('registers.store', 'sor'), ['divi_code' => 'SN01/1', 'particular' => 'Digging', 'unit' => 'cum', 'range_id' => ''])->assertRedirect();
        $item = DB::table('sor_items')->first();
        $this->assertNull($item->range_id);   // all ranges

        $this->actingAs($this->division)->post(route('registers.rates.add', ['sor', $item->id]), ['effective_from' => '2026-04-01', 'rate' => 120.5])->assertRedirect();
        $this->actingAs($this->division)->post(route('registers.rates.add', ['sor', $item->id]), ['effective_from' => '2026-04-01', 'rate' => 99])->assertStatus(422);
        $this->actingAs($this->division)->post(route('registers.rates.add', ['sor', $item->id]), ['effective_from' => '2026-10-01', 'rate' => 130])->assertRedirect();
        $this->actingAs($this->division)->get(route('registers.edit', ['sor', $item->id]))->assertOk()->assertSee('01-10-2026')->assertSee('120.50');
        $this->assertSame(2, DB::table('sor_rates')->count());

        // once a voucher item uses the code it cannot be renamed or deleted
        $voucher = \App\Models\Voucher::create(['financial_year_id' => $this->fy(), 'range_id' => $this->r1->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => 1, 'budget_code' => 'A1', 'party_name' => 'P', 'payable_total_amount' => 1, 'net_amount' => 1]);
        $voucher->items()->create(['line_no' => 1, 'raw_line' => '', 'sor_code' => 'SN01/1', 'description' => 'Digging', 'quantity' => 1, 'unit' => 'cum', 'rate' => 120, 'amount' => 120]);
        $this->actingAs($this->division)->put(route('registers.update', ['sor', $item->id]), ['divi_code' => 'SN01/2', 'particular' => 'Digging'])->assertSessionHasErrors('divi_code');
        $this->actingAs($this->division)->put(route('registers.update', ['sor', $item->id]), ['divi_code' => 'SN01/1', 'particular' => 'Digging', 'unit' => 'cum', 'tender_code' => 'T1'])->assertRedirect();
        $this->assertSame('T1', DB::table('sor_items')->value('tender_code'));
        $this->actingAs($this->division)->put(route('registers.update', ['sor', $item->id]), ['divi_code' => 'SN01/1', 'particular' => 'Changed', 'unit' => 'cum'])->assertSessionHasErrors('particular');   // frozen once used
        $rateId = DB::table('sor_rates')->value('id');
        $this->actingAs($this->division)->delete(route('registers.rates.delete', ['sor', $item->id, $rateId]))->assertStatus(422);
        $this->actingAs($this->division)->post(route('registers.rates.add', ['sor', $item->id]), ['effective_from' => '2027-01-01', 'rate' => 140])->assertRedirect();   // a new dated rate is still fine
        $this->actingAs($this->division)->delete(route('registers.destroy', ['sor', $item->id]))->assertSessionHasErrors('delete');
        $this->assertSame(1, DB::table('sor_items')->count());

        // an unused item deletes together with its rates
        $free = DB::table('sor_items')->insertGetId(['financial_year_id' => $this->fy(), 'divi_code' => 'SN01/9', 'particular' => 'Spare']);
        DB::table('sor_rates')->insert(['sor_item_id' => $free, 'effective_from' => '2026-04-01', 'rate' => 5, 'source_col' => 1]);
        $this->actingAs($this->division)->delete(route('registers.destroy', ['sor', $free]))->assertRedirect();
        $this->assertSame([1, 3], [DB::table('sor_items')->count(), DB::table('sor_rates')->count()]);
    }

    public function test_estimate_amount_is_rate_times_quantity(): void
    {
        $this->actingAs($this->division)->post(route('registers.store', 'estimates'), ['particular' => 'Pit', 'rate' => '12.5', 'quantity' => '8'])->assertRedirect();
        $this->assertEquals(100, DB::table('estimate_items')->value('amount'));
    }

    public function test_empty_register_says_so_and_offers_add(): void
    {
        $this->actingAs($this->division)->get(route('registers.index', 'cancelled-cheques'))->assertOk()->assertSee('No records yet for')->assertSee('Add one');
    }

    public function test_overview_page_lists_the_registers_by_group_with_counts_and_add_links(): void
    {
        DB::table('deduction_cheques')->insert(['financial_year_id' => $this->fy(), 'advice_month' => 'Nov', 'advice_no' => 1, 'amount' => 10]);
        $this->actingAs($this->division)->get(route('registers.home'))->assertOk()->assertSee('Other registers')->assertSee('Deduction cheques (per advice)')->assertSee('1 record')
            ->assertSee(route('registers.create', 'deduction-cheques'), false)->assertSee(route('registers.index', 'sor'), false);
        // a range login sees only what its role may open
        $this->actingAs($this->r1)->get(route('registers.home'))->assertOk()->assertDontSee('Deduction cheques (per advice)')->assertSee('D.Wager register');
        // the sidebar groups the registers
        $this->actingAs($this->division)->get(route('registers.index', 'sor'))->assertOk()->assertSee('All registers (overview)');
    }

    public function test_d_wager_salary_rows_can_be_added_edited_and_the_totals_are_recalculated(): void
    {
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wager-salaries'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'Ramesh', 'salary_year' => 2026, 'salary_month' => 'Nov',
            'basic_pay' => 10000, 'd_a' => 500, 'hra' => 1000, 'gpf' => 200, 'p_tax' => 100, 'total' => 1, 'net_amount' => 1])->assertRedirect(route('registers.index', 'd-wager-salaries'));
        $row = DB::table('d_wager_salaries')->first();
        $this->assertEquals([$this->r1->id, 11500, 300, 11200], [$row->range_id, $row->total, $row->total_deduction, $row->net_amount]);   // typed totals are ignored

        $this->actingAs($this->r1)->put(route('registers.update', ['d-wager-salaries', $row->id]), ['d_wager_code' => 'DW1', 'd_wager_name' => 'Ramesh', 'salary_year' => 2026, 'salary_month' => 'Nov', 'basic_pay' => 12000, 'tds' => 50])->assertRedirect();
        $row = DB::table('d_wager_salaries')->first();
        $this->assertEquals([12000, 50, 11950], [$row->total, $row->total_deduction, $row->net_amount]);

        $this->actingAs($this->r1)->get(route('registers.index', 'd-wager-salaries'))->assertOk()->assertSee(route('registers.edit', ['d-wager-salaries', $row->id]), false);
        $this->actingAs($this->r2)->get(route('registers.edit', ['d-wager-salaries', $row->id]))->assertNotFound();   // another range cannot reach it
    }

    public function test_d_wager_arrears_accept_negative_differences_and_are_not_recalculated(): void
    {
        $this->actingAs($this->r1)->post(route('registers.store', 'd-wager-arrears'), ['d_wager_code' => 'DW1', 'd_wager_name' => 'Ramesh', 'total' => '-8000', 'total_deduction' => '200', 'net_amount' => '-8200'])->assertRedirect();
        $row = DB::table('d_wager_arrears')->first();
        $this->assertEquals([-8000, 200, -8200], [$row->total, $row->total_deduction, $row->net_amount]);
    }

    public function test_registers_that_had_no_filter_now_offer_one(): void
    {
        DB::table('cancelled_cheques')->insert([['financial_year_id' => $this->fy(), 'cheque_no' => '1', 'month' => 'Oct', 'party_name' => 'A'], ['financial_year_id' => $this->fy(), 'cheque_no' => '2', 'month' => 'Nov', 'party_name' => 'B']]);
        $this->actingAs($this->division)->get(route('registers.index', ['cancelled-cheques', 'f_month' => 'Nov']))->assertOk()->assertSee('>B<', false)->assertDontSee('>A<', false)->assertSee('name="f_month"', false);
    }

    public function test_manage_links_are_shown_only_to_the_roles_that_can_open_them(): void
    {
        $parties = route('finance.registration.parties.index');
        $this->actingAs($this->division)->get(route('registers.index', 'parties'))->assertOk()->assertDontSee($parties, false);   // range-only screen: a division login would get a 403
        $this->actingAs($this->division)->get(route('registers.home'))->assertOk()->assertDontSee($parties, false)->assertSee(route('division.cash-accounts.index'), false);
        $this->actingAs($this->r1)->get(route('registers.index', 'parties'))->assertOk()->assertSee($parties, false);
        $this->actingAs($this->r1)->get($parties)->assertOk();
        $this->actingAs($this->division)->get($parties)->assertForbidden();
    }
}
