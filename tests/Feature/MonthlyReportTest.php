<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_division_user_can_access_monthly_reports_page(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $response = $this->actingAs($divisionUser)->get(route('division.monthly-reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Build a monthly statement');
        $response->assertSee('Month');
        $response->assertSee('Payment Mode');
        $response->assertSee('Bill Type');
        $response->assertSee('IFMS');
        $response->assertSee('SNA');
        $response->assertSee('એકથી વધુ સિલેક્ટ કરી શકો છો, તો તેનો ભેગો રિપોર્ટ ડાઉનલોડ થશે.');
        $response->assertSee('Form-53 Abstract');
        $response->assertSee('Form-53 New');
        $response->assertSee('Reconciliation');
        $response->assertSee('ePayment Report');
        $response->assertSee('Deduction Reports');
        $response->assertSee('Deduction Reports Yearly (વાર્ષિક)');
        $response->assertSee('GPF &amp; NPS Reports', false);
        $response->assertSee('Range Reports');
        $response->assertSee('Challan Report');
        $response->assertSee('Pay Slips');
        $response->assertSee('Reports & Statements');
        $response->assertSee('href="'.route('reports.index').'"', false);
        $response->assertSee('href="'.route('reports.centre').'"', false);
    }

    public function test_range_user_cannot_access_division_monthly_reports_page(): void
    {
        $rangeUser = User::factory()->create(['role' => 'range']);

        $response = $this->actingAs($rangeUser)->get(route('division.monthly-reports.index'));

        $response->assertStatus(403);
    }

    public function test_schemes_endpoint_returns_options_for_modes(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        // 1. IFMS
        $ifmsResponse = $this->actingAs($divisionUser)->getJson(route('division.monthly-reports.schemes', [
            'payment_mode' => 'IFMS',
        ]));
        $ifmsResponse->assertStatus(200);
        $ifmsResponse->assertJson([
            'success' => true,
            'payment_mode' => 'IFMS',
            'options' => ['Contingency', 'Simple Receipt'],
        ]);

        // 2. SNA
        $snaResponse = $this->actingAs($divisionUser)->getJson(route('division.monthly-reports.schemes', [
            'payment_mode' => 'SNA',
        ]));
        $snaResponse->assertStatus(200);
        $snaResponse->assertJson([
            'success' => true,
            'payment_mode' => 'SNA',
        ]);
        $snaResponse->assertJsonFragment(['2406- National Bamboo Mission']);
    }

    public function test_preview_endpoint_compiles_monthly_report_data(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        // the report reads treasury-approved vouchers: one voucher of advice 77, approved on 15 April
        $range = User::factory()->create(['role' => 'range', 'division_id' => $divisionUser->id]);
        Voucher::create([
            'financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'entry_type' => 'Tender Entry', 'serial_number' => 1, 'budget_code' => 'A3',
            'scheme' => '02- Divisional', 'party_name' => 'Test Party', 'payable_total_amount' => 25000, 'total_deduction' => 500, 'net_amount' => 24500, 'tds' => 250, 'deduction_labour_cess' => 250,
            'payment_mode' => 'IFMS', 'ifms_bill_type' => 'Simple Receipt', 'advice_no' => 77, 'advice_date' => '2026-04-15', 'bill_register_no' => '99/2026-27',
            'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-04-15', 'treasury_approval_month' => 'Apr', 'treasury_voucher_no' => '12',
        ]);

        $response = $this->actingAs($divisionUser)->postJson(route('division.monthly-reports.preview'), [
            'month' => 'Apr',
            'payment_mode' => 'IFMS',
            'bill_types' => ['Simple Receipt'],
            'report_type' => 'form_53_abstract',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'month' => 'Apr',
            'payment_mode' => 'IFMS',
            'report_type' => 'form_53_abstract',
        ]);
        $response->assertJsonPath('data.totals.count', 1);
        $response->assertJsonPath('data.bills.0.advice_no', 77);
        $response->assertJsonPath('data.totals.gross', 25000);
        $response->assertJsonPath('data.totals.deductions', 500);
        $response->assertJsonPath('data.totals.it_tds', 250);
        $response->assertJsonPath('data.totals.net', 24500);
    }

    public function test_form_53_follows_the_chosen_bill_type_and_prints_the_calendar_year(): void
    {
        $div = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $div->id]);
        \App\Models\BudgetCode::create(['budget_code' => 'A3', 'scheme' => '02- Divisional', 'operating_head' => '2406/26 Revenue', 'object_code' => '1300', 'description' => '1300 Office Expenses', 'payment_mode' => 'IFMS', 'rate' => 1]);
        foreach ([[1, 'Simple Receipt', 1000], [2, 'Contingency', 400]] as [$n, $type, $amt]) {
            Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'entry_type' => 'Tender Entry', 'serial_number' => $n, 'budget_code' => 'A3', 'scheme' => '02- Divisional',
                'party_name' => 'P', 'payable_total_amount' => $amt, 'net_amount' => $amt, 'payment_mode' => 'IFMS', 'ifms_bill_type' => $type, 'advice_no' => $n, 'advice_date' => '2026-07-10', 'bill_register_no' => $n.'/2026-27',
                'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-07-12', 'treasury_approval_month' => 'Jul', 'treasury_voucher_no' => (string) $n]);
        }
        $grand = fn (array $bill) => $this->actingAs($div)->postJson(route('division.monthly-reports.preview'), ['month' => 'Jul', 'payment_mode' => 'IFMS', 'bill_types' => $bill, 'report_type' => 'form_53_abstract'])->json('data.d36_sections.grand_total_during_month');
        $this->assertEquals(1000, $grand(['Simple Receipt']));
        $this->assertEquals(400, $grand(['Contingency']));
        $this->assertEquals(1400, $grand(['Simple Receipt', 'Contingency']));

        $this->actingAs($div)->get(route('division.monthly-reports.print', ['month' => 'Jul', 'payment_mode' => 'IFMS', 'bill_types' => ['Simple Receipt'], 'report_type' => 'form_53_abstract']))
            ->assertOk()->assertSee('Jul-2026')->assertSee('Bill types:')->assertSee('Simple Receipt')->assertDontSee('All (Simple Receipt + Contingency)');
        $this->actingAs($div)->get(route('division.monthly-reports.print', ['month' => 'Jul', 'payment_mode' => 'IFMS', 'report_type' => 'form_53_abstract']))->assertOk()->assertSee('All (Simple Receipt + Contingency)');   // no bill type chosen = all, and the page says so
        $this->actingAs($div)->get(route('division.monthly-reports.print', ['month' => 'Jan', 'payment_mode' => 'IFMS', 'report_type' => 'form_53_new']))->assertOk()->assertDontSee('Jan-2026');
    }

    public function test_d36_abstract_numbers_run_on_across_minor_heads_prints_whole_rupees_and_one_grand_total(): void
    {
        $div = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $div->id]);
        $schemes = config('form53.schemes');
        $first = array_key_first($schemes);
        $other = collect($schemes)->search(fn ($m) => $m[0] !== $schemes[$first][0]);   // a scheme under a different minor head
        foreach ([['B1', $first, 100000], ['B2', $other, 25000]] as $n => [$code, $scheme, $amt]) {
            \App\Models\BudgetCode::create(['budget_code' => $code, 'scheme' => $scheme, 'operating_head' => '2406/26 Revenue', 'object_code' => '2700', 'description' => '2700 Minor works', 'payment_mode' => 'IFMS', 'rate' => 1]);
            Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'entry_type' => 'Tender Entry', 'serial_number' => $n + 1, 'budget_code' => $code, 'scheme' => $scheme,
                'party_name' => 'P', 'payable_total_amount' => $amt, 'net_amount' => $amt, 'payment_mode' => 'IFMS', 'ifms_bill_type' => 'Simple Receipt', 'advice_no' => $n + 1, 'advice_date' => '2026-07-10', 'bill_register_no' => ($n + 1).'/2026-27',
                'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-07-12', 'treasury_approval_month' => 'Jul', 'treasury_voucher_no' => (string) ($n + 1)]);
        }
        $q = ['month' => 'Jul', 'payment_mode' => 'IFMS', 'report_type' => 'form_53_abstract'];
        $minors = $this->actingAs($div)->postJson(route('division.monthly-reports.preview'), $q)->json('data.d36_sections.demands.0.minor_heads');
        $this->assertCount(2, $minors);
        $this->assertSame([[1], [2]], array_map(fn ($m) => array_column($m['sub_heads'], 'sr_no'), $minors));   // 1, 2 - not 1, 1

        $html = $this->actingAs($div)->get(route('division.monthly-reports.print', $q))->assertOk()->getContent();
        $this->assertStringContainsString('1,25,000', $html);           // Indian grouping, whole rupees
        $this->assertStringNotContainsString('1,25,000.00', $html);
        $this->assertSame(1, substr_count($html, '<tr class="d36-grand">'));   // the demand total is a closing row, not a footer repeated on every page
        $this->assertStringNotContainsString('<tfoot', $html);
        $this->assertStringContainsString('counter(pages)', $html);      // "Page x of y" on the printed / PDF pages
        $this->assertMatchesRegularExpression('/@page\s*\{\s*size: A4 portrait;\s*margin: 17mm 14mm 12mm 25mm;/', $html);
        $this->assertMatchesRegularExpression('/\.d36-section\s*\{[^}]*min-height:\s*297mm;[^}]*padding:\s*17mm 14mm 12mm 25mm;/s', $html);
        $this->assertMatchesRegularExpression('/\.d36-table thead th\s*\{[^}]*background:\s*#5B95F9;/s', $html);
        $this->assertStringContainsString('background: #5B95F9 !important;', $html);
        $this->assertStringContainsString('Payment Mode: IFMS', $html);
        $this->assertStringContainsString('class="d36-subhead-group"', $html);
        $this->assertStringNotContainsString('gujarat-forest-logo.svg', $html);
        $this->assertStringContainsString('href="'.route('reports.centre').'"', $html);
        $this->assertStringContainsString('href="'.route('division.monthly-reports.index').'"', $html);
    }

    public function test_empty_form_53_abstract_keeps_its_layout_and_shows_empty_state(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $html = $this->actingAs($divisionUser)->get(route('division.monthly-reports.print', [
            'month' => 'Jul',
            'payment_mode' => 'IFMS',
            'report_type' => 'form_53_abstract',
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('size: A4 portrait;', $html);
        $this->assertStringContainsString('Form-53 Abstract (D-36)', $html);
        $this->assertStringContainsString('No expenditure data is available for this month', $html);
    }

    public function test_form_63_prints_in_portrait_with_its_own_margins(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $html = $this->actingAs($divisionUser)->get(route('division.monthly-reports.print', [
            'month' => 'Apr',
            'payment_mode' => 'IFMS',
            'report_type' => 'epayment_report',
        ]))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/@page\s*\{\s*size: A4 portrait;\s*margin: 10mm 8mm 12mm 8mm;/', $html);
    }

    public function test_print_endpoint_renders_printable_page(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $response = $this->actingAs($divisionUser)->get(route('division.monthly-reports.print', [
            'month' => 'Apr',
            'payment_mode' => 'IFMS',
            'report_type' => 'form_53_new',
        ]));

        $response->assertStatus(200);
        $response->assertSee('size: A4 landscape;');
        $response->assertSee('GUJARAT STATE FOREST DEPARTMENT');
        $response->assertSee('FORM NO. 53 (NEW)');
        $response->assertSee('મુખ્ય હિસાબનીશ (Head Accountant)');
        $response->assertSee('નાયબ વન સંરક્ષક (Dy. Conservator of Forests)');
    }

    public function test_the_deduction_tables_export_to_excel_with_the_standard_file_name(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $r = $this->actingAs($divisionUser)->get(route('division.monthly-reports.export', ['month' => 'Apr', 'payment_mode' => 'IFMS', 'report_type' => 'deduction_reports', 'bill_types' => ['Simple Receipt', 'Contingency'], 'export' => 'xlsx']))->assertOk();
        $this->assertStringContainsString('Deductions_SimpleReceiptContingency_Apr_', $r->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $r->headers->get('content-disposition'));
        $this->actingAs($divisionUser)->get(route('division.monthly-reports.export', ['month' => 'Apr', 'payment_mode' => 'IFMS', 'report_type' => 'deduction_reports', 'part' => 'tds', 'export' => 'csv']))->assertOk();
    }

    public function test_the_bill_type_box_is_submitted_under_the_name_the_server_reads(): void
    {
        $div = User::factory()->create(['role' => 'division']);
        $html = $this->actingAs($div)->get(route('division.monthly-reports.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="dynamic_select" name="bill_types[]"', $html);   // it was name="items[]", which Print / PDF / Excel never read - every bill type was always included
        $this->assertStringContainsString("'schemes[]'", $html);                                 // SNA switches the box to the scheme list the server reads
    }

    public function test_january_preview_uses_next_calendar_year_and_flags_approved_bills_missing_d36_rows(): void
    {
        $div = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $div->id]);
        Voucher::create([
            'financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'entry_type' => 'Tender Entry', 'serial_number' => 1, 'budget_code' => 'NOHEAD',
            'scheme' => '02- Divisional', 'party_name' => 'No Head Party', 'payable_total_amount' => 1500, 'total_deduction' => 0, 'net_amount' => 1500,
            'payment_mode' => 'IFMS', 'ifms_bill_type' => 'Simple Receipt', 'advice_no' => 91, 'advice_date' => '2027-01-10', 'bill_register_no' => '91/2026-27',
            'treasury_status' => 'Approved', 'treasury_approval_date' => '2027-01-15', 'treasury_approval_month' => 'Jan', 'treasury_voucher_no' => '91',
        ]);

        $preview = $this->actingAs($div)->postJson(route('division.monthly-reports.preview'), [
            'month' => 'Jan',
            'payment_mode' => 'IFMS',
            'bill_types' => ['Simple Receipt'],
            'report_type' => 'form_53_abstract',
        ])->assertOk();

        $preview->assertJsonPath('data.month_year', '2027')
            ->assertJsonPath('data.totals.count', 1)
            ->assertJsonPath('data.d36_sections.demands', []);

        $this->actingAs($div)->get(route('division.monthly-reports.print', [
            'month' => 'Jan',
            'payment_mode' => 'IFMS',
            'bill_types' => ['Simple Receipt'],
            'report_type' => 'form_53_abstract',
        ]))->assertOk()->assertSee('Jan-2027');

        $this->actingAs($div)->get(route('division.monthly-reports.index'))
            ->assertOk()
            ->assertSee('id="snaScope"', false)
            ->assertSee('id="previewStatus"', false)
            ->assertSee('data.month_year', false)
            ->assertSee('Approved bills exist but no D-36 rows were found. Check the budget codes and operating heads with Division.');
    }
}
