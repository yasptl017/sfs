<?php

namespace Tests\Feature;

use App\Models\AllotmentFromCircle;
use App\Models\Bank;
use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiveReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->other = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $this->division->id]);
        $b = BudgetCode::create(['budget_code' => 'A1', 'scheme' => 'Scheme X', 'object_class' => 'Class-2', 'model' => 'Model M', 'payment_mode' => 'IFMS']);
        AllotmentFromCircle::create(['division_id' => $this->division->id, 'budget_code_id' => $b->id, 'ledger_sr' => 1, 'rate' => 1, 'target' => 1, 'amount' => 1000, 'allotment_date' => '2026-04-05', 'source_time_stamp' => '2026-04-05 10:00:00']);
        AllotmentFromCircle::create(['division_id' => $this->division->id, 'budget_code_id' => $b->id, 'ledger_sr' => 2, 'rate' => 1, 'target' => 1, 'amount' => 1500, 'allotment_date' => '2026-08-05', 'source_time_stamp' => '2026-08-05 10:00:00']);
        DB::table('allotments_to_range')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->range->id, 'budget_code_id' => $b->id, 'ledger_sr' => 1, 'target' => 5, 'amount' => 800, 'source_time_stamp' => '2026-05-01 10:00:00']);
        $car = Vehicle::create(['range_id' => $this->range->id, 'vehicle_model_name' => 'Bolero', 'vehicle_no' => 'GJ-09-AB-1234', 'holding_officer' => 'RFO']);
        $mk = fn (User $r, int $n, array $o = []) => Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $r->id, 'range_name' => $r->name, 'entry_type' => 'Tender Entry', 'serial_number' => $n,
            'budget_code' => 'A1', 'scheme' => 'Scheme X', 'party_code' => 'P1', 'party_name' => 'Party One', 'entry_month' => 'Jun', 'payable_total_amount' => 300, 'total_deduction' => 10, 'net_amount' => 290, 'payment_mode' => 'IFMS',
            'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-06-20', 'place' => 'Plot 9', 'round' => 'R', 'beat' => 'B', 'register_name' => 'Dead Stock Reg', 'vehicle_id' => $r->id === $this->range->id ? $car->id : null], $o));
        $mk($this->range, 1)->items()->create(['line_no' => 1, 'sor_code' => 'X/1', 'description' => 'Digging', 'work_order_no' => 'WO-1', 'quantity' => 2, 'unit' => 'nos', 'rate' => 150, 'amount' => 300, 'raw_line' => '[]']);
        $mk($this->other, 1, ['payable_total_amount' => 999]);
    }

    public function test_every_report_renders_and_exports_for_the_division(): void
    {
        foreach (array_keys(\App\Http\Controllers\Admin\Finance\LiveReportController::REPORTS) as $slug) {
            $this->actingAs($this->division)->get(route('reports.live.show', $slug))->assertOk()->assertSee('Live report');
            $this->actingAs($this->division)->get(route('reports.live.show', [$slug, 'export' => 'csv']))->assertOk();
            $this->actingAs($this->division)->get(route('reports.live.show', [$slug, 'export' => 'xlsx']))->assertOk();
        }
    }

    public function test_reports_catalogue_brings_division_and_live_reports_together(): void
    {
        $catalogue = $this->actingAs($this->division)->get(route('reports.index'))->assertOk()
            ->assertSee('Reports & Statements')
            ->assertSee('Reports &amp; Statements', false)
            ->assertDontSee('Reports &amp;amp; Statements', false)
            ->assertSee('Monthly Reports')
            ->assertSee('Partywise Payment')
            ->assertSee('Unit Register')
            ->assertDontSee('Unit Register 2.0')
            ->assertDontSee('Wing-wise Unit Register')
            ->assertSee(route('division.monthly-reports.index'), false);

        $catalogue->assertSee('Monthly accounts for the Circle')->assertSee('Deductions and statutory recoveries')->assertSee('Voucher status and analysis');   // one page, grouped by theme
        $this->actingAs($this->division)->get(route('reports.live.index'))->assertOk()->assertSee('Monthly Reports');
    }

    public function test_a_range_sees_only_its_own_vouchers_and_no_allotment_ledgers(): void
    {
        $this->actingAs($this->range)->get(route('reports.index'))->assertOk()
            ->assertSee('Voucher Print')->assertSee('Abstract Print')->assertDontSee('Monthly Reports');

        $r = $this->actingAs($this->range)->get(route('reports.live.show', 'partywise'))->assertOk();
        $this->assertSame(300.0, (float) $r->viewData('rows')[0]['payable']);   // not 300 + 999
        $this->actingAs($this->range)->get(route('reports.live.show', 'plotwise'))->assertOk()->assertSee('Plot 9');
        $this->actingAs($this->range)->get(route('reports.live.show', 'carhistory'))->assertOk()->assertSee('GJ-09-AB-1234');
        $this->actingAs($this->range)->get(route('reports.live.show', 'circlehistory'))->assertForbidden();
        $this->actingAs($this->range)->get(route('reports.live.show', 'rangehistory'))->assertForbidden();
        $this->actingAs($this->range)->get(route('reports.live.show', 'nope'))->assertNotFound();
    }

    public function test_report_figures(): void
    {
        $p = $this->actingAs($this->division)->get(route('reports.live.show', 'partywise'))->viewData('rows')[0];
        $this->assertSame([2, 1299.0, 1299.0], [(int) $p['bills'], (float) $p['payable'], (float) $p['approved']]);
        $this->actingAs($this->division)->get(route('reports.live.show', 'deadstock'))->assertOk()->assertSee('Dead Stock Reg');
        $this->actingAs($this->division)->get(route('reports.live.show', 'itemwise'))->assertOk()->assertSee('Digging');
        $w = $this->actingAs($this->division)->get(route('reports.live.show', 'workwise'))->viewData('rows')[0];
        $this->assertSame([1, 300.0], [(int) $w['items'], (float) $w['amount']]);
        $sr = collect($this->actingAs($this->division)->get(route('reports.live.show', 'schemerange'))->viewData('rows'))->firstWhere('range', 'Idar');
        $this->assertSame([800.0, 300.0, 500.0], [$sr['allot'], $sr['billed'], $sr['balance']]);
        $m = $this->actingAs($this->division)->get(route('reports.live.show', ['modelwise', 'month' => 'Jun']))->viewData('rows')[0];
        $this->assertSame('Model M', $m['model']);
        $this->assertSame(1000.0, $m['allot']);   // the August restatement is after June's month-end
        $this->assertSame(1299.0, $m['c']);
    }

    public function test_history_reports_filter_by_date_condition_and_show_the_change(): void
    {
        $all = $this->actingAs($this->division)->get(route('reports.live.show', 'circlehistory'))->viewData('rows');
        $this->assertSame([1000.0, 500.0], [$all[0]['change'], $all[1]['change']]);
        $this->assertCount(1, $this->actingAs($this->division)->get(route('reports.live.show', ['circlehistory', 'cond' => 'after', 'date' => '2026-06-01']))->viewData('rows'));
        $this->assertCount(1, $this->actingAs($this->division)->get(route('reports.live.show', ['circlehistory', 'cond' => 'exact', 'date' => '2026-04-05']))->viewData('rows'));
        $this->assertCount(2, $this->actingAs($this->division)->get(route('reports.live.show', ['circlehistory', 'cond' => 'between', 'date' => '2026-04-01', 'date2' => '2026-09-01']))->viewData('rows'));
        $this->assertCount(0, $this->actingAs($this->division)->get(route('reports.live.show', ['rangehistory', 'cond' => 'before', 'date' => '2026-05-01']))->viewData('rows'));
        $this->assertCount(1, $this->actingAs($this->division)->get(route('reports.live.show', ['rangehistory', 'cond' => 'before', 'date' => '2026-05-02']))->viewData('rows'));
    }

    public function test_vehicle_numbers_are_checked_and_banks_are_managed_by_the_division(): void
    {
        $post = fn (string $no) => $this->actingAs($this->range)->post(route('vehicles.store'), ['vehicle_model_name' => 'Jeep', 'vehicle_no' => $no, 'holding_officer' => 'X']);
        $post('GJ 09 AB 1')->assertSessionHasErrors('vehicle_no');
        $post('gj-09-ab-5678')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehicles', ['vehicle_no' => 'GJ-09-AB-5678', 'range_id' => $this->range->id]);
        $post('GJ-09-AB-5678')->assertSessionHasErrors('vehicle_no');   // unique

        $this->actingAs($this->range)->get(route('banks.index'))->assertForbidden();
        $this->actingAs($this->division)->post(route('banks.store'), ['bank_name' => 'Test Bank'])->assertSessionHasNoErrors();
        $this->assertSame('THE MANAGER TEST BANK', Bank::where('bank_name', 'Test Bank')->value('cheque_issue_to'));
        $this->actingAs($this->division)->post(route('banks.store'), ['bank_name' => 'Test Bank'])->assertSessionHasErrors('bank_name');
    }

    public function test_a_voucher_can_be_linked_to_the_range_own_vehicle_only(): void
    {
        BudgetCode::where('budget_code', 'A1')->update(['scheme_year' => '2026-27']);
        DB::table('allotments_to_range')->where('range_id', $this->range->id)->update(['amount' => 100000]);
        $car = Vehicle::where('range_id', $this->range->id)->firstOrFail();
        $foreign = Vehicle::create(['range_id' => $this->other->id, 'vehicle_model_name' => 'X', 'vehicle_no' => 'GJ-01-AA-0001']);
        $payload = fn (int $vid) => ['v' => ['entry_month' => 'Jun', 'budget_code' => 'A1', 'party_code' => 'P1', 'party_name' => 'Party', 'approved_percent' => 100, 'vehicle_id' => $vid], 'items' => [['description' => 'Fuel', 'amount' => 100]]];

        $this->actingAs($this->range)->post(route('finance.tender-entries.store'), $payload($foreign->id))->assertSessionHasErrors('v.vehicle_id');
        $this->actingAs($this->range)->post(route('finance.tender-entries.store'), $payload($car->id))->assertRedirect();
        $this->assertSame($car->id, (int) Voucher::where('description', null)->orderByDesc('id')->value('vehicle_id'));
    }
}
