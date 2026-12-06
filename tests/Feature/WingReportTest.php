<?php

namespace Tests\Feature;

use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        foreach ([['A1', 'CFP', 'S1', 'Class-2'], ['A2', 'CFP', 'S1', 'Class-3'], ['B1', 'FM', 'S2', 'Class-2']] as [$code, $wing, $scheme, $class]) {
            $b = BudgetCode::create(['budget_code' => $code, 'wing' => $wing, 'scheme' => $scheme, 'object_class' => $class, 'operating_head' => '2406', 'payment_mode' => 'IFMS']);
            DB::table('allotments_from_circle')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'budget_code_id' => $b->id, 'amount' => 10000, 'allotment_date' => '2026-04-05', 'source_time_stamp' => '2026-04-05 10:00:00']);
        }
        DB::table('lc_entries')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'serial_number' => 1, 'scheme' => 'S1', 'class' => 'Class-2', 'entry_date' => '2026-04-10', 'amount' => 6000]);
        Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'range_name' => 'Idar', 'entry_type' => 'Free Entry', 'serial_number' => 1, 'budget_code' => 'A1', 'scheme' => 'S1', 'class' => 'Class-2',
            'party_name' => 'P', 'payable_total_amount' => 2500, 'net_amount' => 2500, 'total_deduction' => 0, 'payment_mode' => 'IFMS', 'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-04-20']);
    }

    public function test_it_totals_by_wing_scheme_and_class_and_ties_to_the_grand_total(): void
    {
        $r = $this->actingAs($this->division)->get(route('division.wing-report.index', ['month' => 'Apr']))->assertOk()->assertSee('Wing-wise Report')->assertSee('Total wing CFP')->assertSee('Total wing FM');
        $k = $r->viewData('kpi');
        $this->assertSame(30000.0, $k['allot']);
        $this->assertSame(6000.0, $k['lc']);
        $this->assertSame(2500.0, $k['c']);
        $this->assertSame(3500.0, $k['lc_hand']);
        $this->assertSame(41.7, $k['pct_lc']);
        $cfp = collect($r->viewData('rows'))->firstWhere('label', 'Total wing CFP');
        $this->assertSame(20000.0, $cfp['allot']);
    }

    public function test_the_wing_filter_and_exports_work_and_only_the_division_may_open_it(): void
    {
        $r = $this->actingAs($this->division)->get(route('division.wing-report.index', ['month' => 'Apr', 'wing' => ['FM']]))->assertOk();
        $this->assertSame(10000.0, $r->viewData('kpi')['allot']);
        $x = $this->actingAs($this->division)->get(route('division.wing-report.index', ['month' => 'Apr', 'export' => 'xlsx']))->assertOk();
        $this->assertStringContainsString('WingWise_ALL_Apr_', $x->headers->get('content-disposition'));
        $this->actingAs(User::factory()->create(['role' => 'range', 'division_id' => $this->division->id]))->get(route('division.wing-report.index'))->assertForbidden();
    }

    public function test_any_print_page_can_be_returned_as_pdf_with_format_pdf(): void
    {
        if (\App\Support\PdfRenderer::browser() === null) {
            $this->markTestSkipped('No Edge / Chrome on this machine.');
        }
        $this->actingAs($this->division)->get(route('division.wing-report.index', ['month' => 'Apr']))->assertOk()->assertSee('format=pdf', false);
        $r = $this->actingAs($this->division)->get(route('division.wing-report.index', ['month' => 'Apr', 'format' => 'pdf']))->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }
}
