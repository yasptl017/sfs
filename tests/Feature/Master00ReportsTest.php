<?php

namespace Tests\Feature;

use App\Models\AllotmentFromCircle;
use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** RNG Budget, LC Sheet, Summary, Unit Registers, Advice + Range, Query Builder and Detail Posting on one small known data set. */
class Master00ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $r1;

    private User $r2;

    protected function setUp(): void
    {
        parent::setUp();
        $fy = CurrentFinancialYear::id();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->r1 = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->r2 = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $this->division->id]);
        $b = BudgetCode::create(['budget_code' => 'A1', 'scheme' => 'Scheme X', 'object_class' => 'Class-2', 'model' => 'Model M', 'wing' => 'FM', 'operating_head' => '2406/26 Revenue', 'payment_mode' => 'IFMS', 'rate' => 10]);
        AllotmentFromCircle::create(['division_id' => $this->division->id, 'budget_code_id' => $b->id, 'ledger_sr' => 1, 'rate' => 1, 'target' => 1, 'amount' => 1000, 'allotment_date' => '2026-04-05', 'source_time_stamp' => '2026-04-05 10:00:00']);
        foreach ([[$this->r1, 600], [$this->r2, 200]] as $i => [$r, $amt]) {
            DB::table('allotments_to_range')->insert(['financial_year_id' => $fy, 'division_id' => $this->division->id, 'range_id' => $r->id, 'budget_code_id' => $b->id, 'ledger_sr' => $i + 1, 'target' => 5, 'amount' => $amt]);
        }
        DB::table('lc_entries')->insert(['financial_year_id' => $fy, 'division_id' => $this->division->id, 'serial_number' => 1, 'scheme' => 'Scheme X', 'class' => 'Class-2', 'entry_date' => '2026-05-01', 'amount' => 500]);

        $mk = fn (int $n, float $amt, array $o = []) => Voucher::create(array_merge(['financial_year_id' => $fy, 'range_id' => $this->r1->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => $n, 'budget_code' => 'A1',
            'scheme' => 'Scheme X', 'class' => 'Class-2', 'model' => 'Model M', 'party_name' => 'Party '.$n, 'entry_month' => 'Jun', 'payable_total_amount' => $amt, 'total_deduction' => 10, 'net_amount' => $amt - 10, 'payment_mode' => 'IFMS',
            'received_at_division' => 'Not Received', 'deduction_sgst' => 1, 'deduction_cgst' => 2, 'tds' => 3, 'p_tax' => 4], $o));
        $mk(1, 100);                                                                             // at range
        $mk(2, 150, ['received_at_division' => 'Received']);                                       // at Division
        $mk(3, 50, ['advice_no' => 1, 'advice_date' => '2026-06-05', 'ifms_bill_type' => 'Simple Receipt', 'bill_register_no' => '1/2026-27']);   // advice, not received, at treasury
        $mk(4, 200, ['received_at_division' => 'Received', 'advice_no' => 2, 'advice_date' => '2026-06-08', 'ifms_bill_type' => 'Contingency', 'bill_register_no' => '2/2026-27',
            'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-06-10', 'treasury_voucher_no' => 'T9']);                     // expenditure booked in June
        $mk(5, 999, ['rejected_reason' => 'wrong']);                                               // rejected: never counted
        // the Division office is a unit too: its own allotment and an approved voucher of 77 (advice 3)
        DB::table('allotments_to_range')->insert(['financial_year_id' => $fy, 'division_id' => $this->division->id, 'range_id' => $this->division->id, 'budget_code_id' => $b->id, 'ledger_sr' => 9, 'target' => 1, 'amount' => 300]);
        $mk(6, 77, ['range_id' => $this->division->id, 'range_name' => 'Division', 'received_at_division' => 'Received', 'advice_no' => 3, 'advice_date' => '2026-06-12', 'ifms_bill_type' => 'Simple Receipt',
            'bill_register_no' => '3/2026-27', 'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-06-15', 'treasury_voucher_no' => 'T10']);
    }

    private function spec($response): array
    {
        return $response->viewData('spec');
    }

    private function row(array $spec, string $key, string $value): array
    {
        return collect($spec['rows'])->firstWhere($key, $value);
    }

    public function test_rng_budget_buckets(): void
    {
        $s = $this->spec($this->actingAs($this->r1)->get(route('rfs.budget'))->assertOk());
        $t = collect($s['rows'])->last();
        $this->assertSame([600.0, 500.0, 200.0, 100.0, 150.0, 50.0, 100.0], [$t['allot'], $t['entered'], $t['exp'], $t['at_range'], $t['at_division'], $t['rng_advice'], $t['remaining']]);
        $this->assertEqualsWithDelta(83.33, $t['pct'], 0.01);
        $this->assertCount(9, $s['kpis']);
        // a range cannot read another range's budget; the Division picks the range
        $s2 = $this->spec($this->actingAs($this->division)->get(route('rfs.budget', ['range_id' => $this->r2->id]))->assertOk());
        $this->assertSame(200.0, collect($s2['rows'])->last()['allot']);
        $s3 = $this->spec($this->actingAs($this->division)->get(route('rfs.budget', ['range_id' => $this->division->id]))->assertOk());
        $t3 = collect($s3['rows'])->last();
        $this->assertSame([300.0, 77.0, 77.0], [$t3['allot'], $t3['entered'], $t3['exp']]);
        $this->actingAs($this->division)->get(route('rfs.budget'))->assertOk()->assertSee('>Division<', false);
        $this->actingAs($this->division)->get(route('rfs.budget', ['range_id' => 999999]))->assertForbidden();
    }

    public function test_lc_sheet_formulas(): void
    {
        $s = $this->spec($this->actingAs($this->division)->get(route('reports.lc-sheet', ['month' => 'Jun']))->assertOk());
        $r = $this->row($s, 'scheme', 'Scheme X');
        $this->assertSame([1000.0, 0.0, 277.0, 277.0, 100.0, 150.0, 50.0], [$r['allot'], $r['p'], $r['c'], $r['total'], $r['rng'], $r['div'], $r['treasury']]);
        $this->assertSame([500.0, 173.0, 150.0, 173.0, 423.0, 500.0], [$r['issued'], $r['in_hand'], $r['div_max'], $r['rng_div_max'], $r['planning'], $r['pending_lc']]);
        $this->assertEqualsWithDelta(55.4, $r['pct_lc'], 0.01);
        $this->assertSame(13, count($s['kpis']));
        $this->actingAs($this->r1)->get(route('reports.lc-sheet'))->assertForbidden();
    }

    public function test_summary_requirement_chain_and_manual_entries(): void
    {
        $this->actingAs($this->division)->post(route('reports.summary.entries.save', ['month' => 'Jun']), ['rows' => ['A1' => ['change_in_pending_vouchers' => 10, 'change_in_requirement' => 20, 'remarks' => 'note']]])->assertRedirect();
        $s = $this->spec($this->actingAs($this->division)->get(route('reports.summary', ['month' => 'Jun']))->assertOk());
        $r = $this->row($s, 'scheme', 'Scheme X');
        $this->assertSame([300.0, 310.0, 330.0, 223.0, 107.0, 'A1: note'], [$r['pend'], $r['net'], $r['req'], $r['bal'], $r['extra'], $r['remarks']]);
        $this->assertNotNull($this->row($s, 'head', 'Total 2406/26 Revenue'));
        // clearing the three fields removes the entry
        $this->actingAs($this->division)->post(route('reports.summary.entries.save', ['month' => 'Jun']), ['rows' => ['A1' => ['change_in_pending_vouchers' => '', 'change_in_requirement' => '', 'remarks' => '']]]);
        $this->assertSame(0, DB::table('summary_entries')->count());
        $this->actingAs($this->division)->get(route('reports.summary.entries', ['month' => 'Jun']))->assertOk();
    }

    public function test_unit_registers_matrix(): void
    {
        $e = $this->spec($this->actingAs($this->division)->get(route('reports.unit-register', ['metric' => 'expenditure', 'from' => 'Apr', 'to' => 'Jun']))->assertOk());
        $t = collect($e['rows'])->last();
        $this->assertSame([77.0, 200.0, 0.0, 277.0], [$t['r'.$this->division->id], $t['r'.$this->r1->id], $t['r'.$this->r2->id], $t['total']]);
        $this->assertSame(1, $e['resultCount']);
        $this->assertSame('Division', $e['columns'][6][0]);   // first unit column, before Idar
        $lc = collect($this->spec($this->actingAs($this->division)->get(route('reports.lc-sheet', ['month' => 'Jun'])))['rows'])->last();
        $this->assertSame($lc['total'], $t['total']);   // the unit register ties to the LC sheet
        $filters = ['metric' => 'allotment', 'wing' => ['FM']];
        $this->actingAs($this->division)->get(route('reports.unit-register-2', $filters))
            ->assertRedirect(route('reports.unit-register', $filters));
        $a = $this->spec($this->actingAs($this->division)->get(route('reports.unit-register', $filters))->assertOk());
        $this->assertSame(1100.0, collect($a['rows'])->last()['total']);   // 600 + 200 + Division 300
        $wingFilters = ['metric' => 'allotment', 'wing' => ['Research']];
        $this->actingAs($this->division)->get(route('reports.unit-register-wing', $wingFilters))
            ->assertRedirect(route('reports.unit-register', $wingFilters + ['show_wing' => '1']));
        $none = $this->spec($this->actingAs($this->division)->get(route('reports.unit-register', $wingFilters + ['show_wing' => '1']))->assertOk());
        $this->assertCount(1, $none['rows']);   // only the total row
        $shownWing = $this->spec($this->actingAs($this->division)->get(route('reports.unit-register', ['show_wing' => '1'])));
        $this->assertSame('Unit Register', $shownWing['title']);
        $this->assertSame('Wing', $shownWing['columns'][1][0]);
        $this->assertSame('Total', collect($shownWing['rows'])->last()['code']);
        $this->assertContains(['name' => 'show_wing', 'label' => 'Show Wing column', 'type' => 'check'], $shownWing['filters']);

        $empty = $this->actingAs($this->division)->get(route('reports.unit-register', ['wing' => ['Research']]))
            ->assertOk()->assertSee('No matching results')->assertSee('No budget codes match these filters.');
        $this->assertSame(0, $empty->viewData('spec')['resultCount']);
    }

    public function test_advice_range_cross_tab_and_register(): void
    {
        $m = $this->spec($this->actingAs($this->division)->get(route('reports.advice-range'))->assertOk());
        $idar = $this->row($m, 'range', 'Idar');
        $this->assertSame([50.0, 200.0, 250.0], [$idar['a1'], $idar['a2'], $idar['cum']]);
        $this->assertSame(327.0, $this->row($m, 'range', 'Total')['cum']);
        $this->assertSame(77.0, $this->row($m, 'range', 'Division')['a3']);
        $this->assertSame('Division', $m['rows'][0]['range']);   // first row
        $l = $this->spec($this->actingAs($this->division)->get(route('reports.advice-range', ['tab' => 'list', 'status' => 'Approved']))->assertOk());
        $this->assertCount(3, $l['rows']);   // advices 2 and 3 + total
        $this->assertSame('T9', $l['rows'][0]['tvn']);
        $p = $this->spec($this->actingAs($this->division)->get(route('reports.advice-range', ['tab' => 'list', 'status' => 'Pending']))->assertOk());
        $this->assertSame(1, (int) $p['rows'][0]['advice_no']);
        $this->actingAs($this->division)->get(route('reports.advice-range', ['month' => 'Jun', 'range' => [$this->r2->id]]))->assertOk();
    }

    public function test_query_builder_filters_orders_totals_and_ignores_unknown_input(): void
    {
        $r = $this->actingAs($this->division)->get(route('reports.query-builder', ['f' => [['col' => 'payable', 'op' => '>', 'val' => '120']], 'order' => 'payable', 'dir' => 'desc', 'cols' => ['sr', 'payable', 'party_name']]))->assertOk();
        $this->assertSame([200.0, 150.0], $r->viewData('page')->getCollection()->pluck('payable')->map(fn ($v) => (float) $v)->all());   // the 999 rejected one is excluded by default
        $this->assertSame(350.0, (float) $r->viewData('totals')['payable']);
        $incl = $this->actingAs($this->division)->get(route('reports.query-builder', ['f' => [['col' => 'payable', 'op' => '>', 'val' => '120']], 'excl' => '0']))->assertOk();
        $this->assertSame(3, $incl->viewData('page')->total());
        $this->assertSame(5 + 1 - 1, $this->actingAs($this->division)->get(route('reports.query-builder'))->viewData('page')->total());   // 6 vouchers, 1 rejected
        $x = $this->actingAs($this->division)->get(route('reports.query-builder', ['f' => [['col' => 'payable); drop table vouchers;--', 'op' => '=', 'val' => '1'], ['col' => 'sr', 'op' => 'LIKE', 'val' => '1']], 'order' => 'nope; --']))->assertOk();
        $this->assertSame(5, $x->viewData('page')->total());   // both bad filters ignored (rejected one still excluded)
        $c = $this->actingAs($this->division)->get(route('reports.query-builder', ['f' => [['col' => 'party_name', 'op' => 'contains', 'val' => 'Party 2']], 'cols' => ['party_name', 'payable'], 'export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Party 2', $c);
        $this->assertStringNotContainsString('Party 1', $c);
        $this->actingAs($this->division)->get(route('reports.query-builder', ['export' => 'xlsx']))->assertOk();
        // a range sees only its own vouchers
        $own = $this->actingAs($this->r2)->get(route('reports.query-builder'))->assertOk();
        $this->assertSame(0, $own->viewData('page')->total());
    }

    public function test_detail_posting_groups_by_range_and_ties_to_the_advice(): void
    {
        $this->actingAs($this->division)->get(route('division.advices.detail-posting', 2))->assertOk()->assertSee('Detail posting - Advice 2')->assertSee('Grand total')->assertSee('Total Idar');
        $csv = $this->actingAs($this->division)->get(route('division.advices.detail-posting', [2, 'export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('200', $csv);
        $this->assertStringContainsString('Grand total', $csv);
        $this->actingAs($this->division)->get(route('division.advices.detail-posting', 77))->assertNotFound();
        $this->actingAs($this->r1)->get(route('division.advices.detail-posting', 2))->assertForbidden();
    }

    public function test_the_new_reports_can_be_printed_as_pdf_exports(): void
    {
        foreach (['reports.lc-sheet', 'reports.summary', 'reports.unit-register', 'reports.advice-range', 'reports.query-builder', 'rfs.budget'] as $name) {
            foreach (['csv', 'xlsx', 'pdf'] as $fmt) {
                $this->actingAs($this->division)->get(route($name, ['export' => $fmt]))->assertOk();
            }
        }
    }

    public function test_detail_posting_sorts_many_vouchers_across_ranges(): void
    {
        foreach ([[$this->r2, 12], [$this->r1, 10], [$this->r2, 3], [$this->r1, 2], [$this->r1, 11]] as $i => [$r, $sr]) {
            Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $r->id, 'range_name' => $r->name, 'entry_type' => 'Tender Entry', 'serial_number' => 100 + $sr, 'budget_code' => 'A1', 'advice_no' => 9,
                'advice_date' => '2026-07-01', 'payable_total_amount' => 10 * ($i + 1), 'net_amount' => 10 * ($i + 1), 'total_deduction' => 0]);
        }
        $d = $this->actingAs($this->division)->get(route('division.advices.detail-posting', 9))->assertOk()->viewData('groups');
        $this->assertSame(['Idar', 'Modasa'], array_column($d, 'range'));
        $this->assertSame([102, 110, 111], array_column($d[0]['lines'], 'voucher_sr') ? array_map(fn ($l) => (int) substr($l['voucher_sr'], -3), $d[0]['lines']) : []);
        $this->assertSame(150.0, $this->actingAs($this->division)->get(route('division.advices.detail-posting', 9))->viewData('grand')['payable']);
    }

    public function test_pending_vouchers_lists_what_the_treasury_has_not_approved_and_where_it_waits(): void
    {
        $s = $this->spec($this->actingAs($this->division)->get(route('reports.pending-vouchers'))->assertOk());
        $this->assertCount(4, $s['rows']);   // vouchers 1, 2, 3 + the total (approved and rejected ones are not pending)
        $this->assertSame(300.0, collect($s['rows'])->last()['payable']);
        $this->assertSame(['Pending at Range', 'Pending at Division', 'Pending at Treasury'], collect($s['rows'])->pluck('where')->filter()->values()->all());

        $d = $this->spec($this->actingAs($this->division)->get(route('reports.pending-vouchers', ['position' => 'division'])));
        $this->assertSame([2, 150.0], [$d['rows'][0]['vsr'], $d['rows'][0]['payable']]);
        $this->assertCount(2, $d['rows']);
        $r = $this->spec($this->actingAs($this->division)->get(route('reports.pending-vouchers', ['range_id' => [$this->r2->id]])));
        $this->assertCount(1, $r['rows']);   // only the total: that range has nothing pending
        $this->actingAs($this->r1)->get(route('reports.pending-vouchers'))->assertForbidden();
        $this->actingAs($this->division)->get(route('reports.pending-vouchers', ['export' => 'csv']))->assertOk();
    }

    public function test_rejected_vouchers_report_lists_rejections_between_two_dates(): void
    {
        Voucher::where('serial_number', 5)->update(['rejection_date' => '2026-12-03']);
        Voucher::where('serial_number', 1)->update(['rejected_reason' => 'late', 'rejection_date' => '2026-11-20']);
        $get = fn (array $q) => $this->spec($this->actingAs($this->division)->get(route('reports.rejected-vouchers', $q))->assertOk());

        $s = $get(['from' => '2026-12-01', 'to' => '2026-12-05']);
        $this->assertCount(2, $s['rows']);   // voucher 5 + the total
        $this->assertSame(['wrong', 999.0], [$s['rows'][0]['reason'], $s['rows'][1]['payable']]);
        $this->assertCount(3, $get(['from' => '2026-11-20', 'to' => '2026-12-03'])['rows']);   // both dates are included
        $this->assertCount(1, $get(['from' => '2026-12-04', 'to' => '2026-12-05'])['rows']);   // nothing rejected then
        $this->assertCount(2, $get(['from' => '2026-12-05', 'to' => '2026-12-01'])['rows']);   // swapped dates are put right
        $this->assertCount(1, $get(['from' => '2026-12-01', 'to' => '2026-12-05', 'range_id' => [$this->r2->id]])['rows']);

        $this->actingAs($this->division)->get(route('reports.rejected-vouchers', ['from' => '2026-12-01', 'to' => '2026-12-05', 'export' => 'xlsx']))->assertOk();
        $this->actingAs($this->division)->get(route('reports.rejected-vouchers', ['export' => 'pdf']))->assertOk();
        $this->actingAs($this->r1)->get(route('reports.rejected-vouchers'))->assertForbidden();
    }

    public function test_modelwise_2_filters_by_scheme_model_range_percent_and_pending(): void
    {
        $get = fn (array $q = []) => $this->spec($this->actingAs($this->division)->get(route('reports.model-wise-2', ['month' => 'Jun'] + $q))->assertOk());
        $s = $get();
        $this->assertSame(['Scheme X', 'Model M', 1000.0, 0.0, 277.0, 277.0, 723.0], [$s['rows'][0]['scheme'], $s['rows'][0]['model'], $s['rows'][0]['allot'], $s['rows'][0]['p'], $s['rows'][0]['c'], $s['rows'][0]['total'], $s['rows'][0]['pending']]);
        $this->assertEqualsWithDelta(27.7, $s['rows'][0]['pct'], 0.01);
        $this->assertSame(1000.0, collect($s['rows'])->last()['allot']);

        // a range: what was distributed to it and what it spent
        $r = $get(['range_id' => [$this->r1->id]])['rows'][0];
        $this->assertSame([600.0, 200.0], [$r['allot'], $r['total']]);
        $d = $get(['range_id' => [$this->division->id]])['rows'][0];
        $this->assertSame([300.0, 77.0], [$d['allot'], $d['total']]);

        $this->assertCount(2, $get(['scheme' => ['Scheme X'], 'model' => ['Model M']])['rows']);
        $this->assertCount(1, $get(['scheme' => ['Nope']])['rows']);        // only the total
        $this->assertCount(1, $get(['min_pct' => 50])['rows']);             // 27.7 % is below
        $this->assertCount(2, $get(['max_pct' => 50, 'pending' => 1])['rows']);
        $this->actingAs($this->division)->get(route('reports.model-wise-2', ['month' => 'Jun', 'export' => 'xlsx']))->assertOk();
        $this->actingAs($this->r1)->get(route('reports.model-wise-2'))->assertForbidden();
    }
}
