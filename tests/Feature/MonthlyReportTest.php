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
        $response->assertSee('Generate and Download Monthly Reports:');
        $response->assertSee('Month:');
        $response->assertSee('Payment Mode:');
        $response->assertSee('Bill Type:');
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

    public function test_print_endpoint_renders_printable_page(): void
    {
        $divisionUser = User::factory()->create(['role' => 'division']);

        $response = $this->actingAs($divisionUser)->get(route('division.monthly-reports.print', [
            'month' => 'Apr',
            'payment_mode' => 'IFMS',
            'report_type' => 'form_53_new',
        ]));

        $response->assertStatus(200);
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
}
