<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_division_user_can_access_summary_reports_page(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $response = $this->actingAs($divisionUser)->get(route('division.summary-reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Generate and Download Summary Reports:');
        $response->assertSee('1. Abstract of Summary Report');
        $response->assertSee('2. Summary (Merged with Salary)');
        $response->assertSee('3. Summary (Only LC - Work)');
    }

    public function test_range_user_cannot_access_division_summary_reports(): void
    {
        $rangeUser = User::factory()->create(['role' => 'range']);

        $response = $this->actingAs($rangeUser)->get(route('division.summary-reports.index'));

        $response->assertStatus(403);
    }

    public function test_preview_endpoint_returns_json_for_all_summary_types(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        // 1. Summary Abstract
        $res1 = $this->actingAs($divisionUser)->postJson(route('division.summary-reports.preview'), [
            'month' => 'Jul',
            'payment_mode' => 'ALL',
            'report_type' => 'summary_abstract',
        ]);
        $res1->assertStatus(200);
        $res1->assertJson(['success' => true, 'report_type' => 'summary_abstract']);
        $res1->assertJsonStructure([
            'data' => [
                'division_name',
                'month',
                'sections',
                'grand_totals' => ['sanctioned', 'released', 'total_exp', 'rem_req'],
            ],
        ]);

        // 2. Merged Salary & W-LC
        $res2 = $this->actingAs($divisionUser)->postJson(route('division.summary-reports.preview'), [
            'month' => 'Jul',
            'payment_mode' => 'IFMS',
            'report_type' => 'summary_merged_salary',
        ]);
        $res2->assertStatus(200);
        $res2->assertJson(['success' => true, 'report_type' => 'summary_merged_salary']);
        $res2->assertJsonStructure([
            'data' => [
                'division_name',
                'groups',
            ],
        ]);

        // 3. Only L-C Model
        $res3 = $this->actingAs($divisionUser)->postJson(route('division.summary-reports.preview'), [
            'month' => 'Jul',
            'payment_mode' => 'ALL',
            'report_type' => 'summary_only_lc',
        ]);
        $res3->assertStatus(200);
        $res3->assertJson(['success' => true, 'report_type' => 'summary_only_lc']);
    }

    public function test_print_endpoint_renders_printable_summary_sheet(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $response = $this->actingAs($divisionUser)->get(route('division.summary-reports.print', [
            'month' => 'Jul',
            'payment_mode' => 'ALL',
            'report_type' => 'summary_abstract',
        ]));

        $response->assertStatus(200);
        $response->assertSee('GUJARAT STATE FOREST DEPARTMENT');
        $response->assertSee('Abstract of SUMMARY of the month');
        $response->assertSee('મુખ્ય હિસાબનીશ');
        $response->assertSee('નાયબ વન સંરક્ષક');

        $this->actingAs($divisionUser)->get(route('division.summary-reports.print', [
            'month' => 'Jan',
            'payment_mode' => 'ALL',
            'report_type' => 'summary_abstract',
        ]))->assertOk()->assertSee('Jan-2027')->assertDontSee('<tfoot', false);

        $xlsx = $this->actingAs($divisionUser)->get(route('division.summary-reports.print', [
            'month' => 'Jul',
            'payment_mode' => 'ALL',
            'report_type' => 'summary_abstract',
            'export' => 'xlsx',
        ]))->assertOk();
        $this->assertStringContainsString('Abstract_of_Summary_Jul_', $xlsx->headers->get('content-disposition'));
    }

    public function test_merged_summary_shows_lc_issued_and_pending_vouchers_while_only_lc_omits_them(): void
    {
        $div = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $div->id]);
        $fy = \App\Support\CurrentFinancialYear::id();
        \App\Models\BudgetCode::create(['budget_code' => 'A1', 'scheme' => '02- Divisional', 'operating_head' => '2406/26 Revenue', 'object_class' => 'Class-3', 'item' => '2100 M&S', 'model' => '2100- Material', 'payment_mode' => 'IFMS', 'rate' => 1]);
        \App\Models\BudgetCode::create(['budget_code' => 'A2', 'scheme' => '02- Divisional', 'operating_head' => '2406/26 Revenue', 'object_class' => 'Class-3', 'item' => '2700 Minor', 'model' => '2700- Minor Works', 'payment_mode' => 'IFMS', 'rate' => 1]);
        \App\Models\LcEntry::create(['financial_year_id' => $fy, 'division_id' => $div->id, 'serial_number' => 1, 'scheme' => '02- Divisional', 'class' => 'Class-3', 'entry_date' => '2026-06-01', 'amount' => 390000, 'lc_order_no' => 'LC-1', 'created_by' => $div->id]);
        \App\Models\Voucher::create(['financial_year_id' => $fy, 'range_id' => $range->id, 'entry_type' => 'Free Entry', 'serial_number' => 1, 'budget_code' => 'A1', 'scheme' => '02- Divisional', 'class' => 'Class-3', 'party_name' => 'Pending P', 'payable_total_amount' => 12000, 'net_amount' => 12000, 'payment_mode' => 'IFMS']);

        $merged = $this->actingAs($div)->get(route('division.summary-reports.print', ['month' => 'Jul', 'payment_mode' => 'IFMS', 'report_type' => 'summary_merged_salary']))->assertOk();
        $merged->assertSee('LC_Issued')->assertSee('Pending<br>vouchers', false)->assertSee('Remarks')->assertSee('rowspan="2"', false)->assertSee('3,90,000')->assertSee('12,000');

        $onlyLc = $this->actingAs($div)->get(route('division.summary-reports.print', ['month' => 'Jul', 'payment_mode' => 'IFMS', 'report_type' => 'summary_only_lc']))->assertOk();
        $onlyLc->assertDontSee('LC_Issued')->assertDontSee('Pending<br>vouchers', false)->assertDontSee('Remarks');
    }
}
