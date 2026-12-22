<?php

namespace Tests\Feature;

use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use App\Support\HeadCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The statutory / treasury statements (per advice, per month or year, reconciliation, bill tracking) and the Reports Centre. */
class StatutoryReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        BudgetCode::create(['budget_code' => 'A3', 'scheme' => '10- FST- 8 Community Forestry Scheme', 'operating_head' => '4406/26 Capital', 'object_class' => 'Class-6', 'object_code' => '5300', 'description' => '5300 Major Works', 'payment_mode' => 'IFMS', 'rate' => 1]);
        // one party, two invoices: 1,00,000 + GST 9,000 each side... payable 1,18,000, SGST/CGST deducted 900 each, TDS 1,000, net 1,15,200
        foreach ([1, 2] as $n) {
            $this->v(['serial_number' => $n, 'bill_no' => 'INV-'.$n, 'bill_date' => '2026-10-20', 'epayment_code' => '1011139'.$n, 'voucher_no_final' => 'SR-'.$n]);
        }
    }

    private function v(array $o): Voucher
    {
        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'budget_code' => 'A3', 'scheme' => '10- FST- 8 Community Forestry Scheme',
            'class' => 'Class-6', 'party_code' => 'P1', 'party_name' => 'Shree Enterprise', 'pan_card_no' => 'ABCPE1234F', 'gst_no' => '24ABCPE1234F1Z5', 'account_no' => '1234567890', 'amount_as_per_approved_rate' => 100000, 'sub_total' => 100000, 'sgst' => 9000, 'cgst' => 9000,
            'payable_total_amount' => 118000, 'deduction_sgst' => 900, 'deduction_cgst' => 900, 'tds' => 1000, 'total_deduction' => 2800, 'net_amount' => 115200, 'advice_no' => 7, 'advice_date' => '2026-11-06', 'ifms_bill_type' => 'Simple Receipt',
            'bill_register_no' => '133/2026-27', 'payment_mode' => 'IFMS', 'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-11-10', 'treasury_approval_month' => 'Nov', 'treasury_voucher_no' => '4', 'received_at_division' => 'Received'], $o));
    }

    public function test_head_code_is_built_from_the_scheme_table(): void
    {
        $p = HeadCode::parts('10- FST- 8 Community Forestry Scheme', '4406/26 Capital', 'Class-6');
        $this->assertSame('026-4406-01-101-10-00-C6', $p['code']);
        $this->assertNull(HeadCode::parts('Unknown scheme', '4406/26', 'Class-6'));
    }

    public function test_every_advice_statement_opens_and_ties_to_the_vouchers(): void
    {
        $get = fn (string $k) => $this->actingAs($this->division)->get(route('division.advices.report', [7, $k]))->assertOk();
        $get('billwise-party')->assertSee('Total of Shree Enterprise')->assertSee('2,36,000.00')->assertSee('INV-1');
        $gst = $get('gst');
        $gst->assertSee('24ABCPE1234F1Z5')->assertSee('Bill No. 133 on Dt. 06/11/2026 of Rs.3,600/-')->assertSee('Rupees Three Thousand Six Hundred Only');
        $get('gst-billwise')->assertSee('Subtotal of 24ABCPE1234F1Z5')->assertSee('3,600.00');
        $get('tds')->assertSee('9510 Income Tax [T.D.S.]')->assertSee('FORESTRY WORKS')->assertSee('2,000.00')->assertSee('SR-1, SR-2');
        $get('tds-new')->assertSee('Schedule of Income Tax Deduction')->assertSee('Verification')->assertSee('ABCPE1234F');
        $get('ptax')->assertSee('9570 Professional Tax');
        $get('gpf')->assertSee('GPF Report');
        $get('nps')->assertSee('NPS Report');
        $this->actingAs($this->division)->get(route('division.advices.report', [7, 'unknown']))->assertNotFound();
        $this->actingAs($this->division)->get(route('division.advices.report', [999, 'gst']))->assertNotFound();
        $this->actingAs($this->range)->get(route('division.advices.report', [7, 'gst']))->assertForbidden();
        $this->actingAs($this->division)->get(route('division.advices.report', [7, 'gst', 'export' => 'xlsx']))->assertOk();
        $this->actingAs($this->division)->get(route('division.advices.report', [7, 'billwise-party', 'export' => 'csv']))->assertOk();
    }

    public function test_month_and_year_statements_follow_the_bill_type(): void
    {
        $this->v(['serial_number' => 3, 'ifms_bill_type' => 'Contingency', 'party_name' => 'Other Party', 'gst_no' => '24ZZZPZ9999Z1Z9', 'advice_no' => 8, 'bill_register_no' => '134/2026-27', 'epayment_code' => '10111399']);
        $q = fn (array $x = []) => ['month' => 'Nov'] + $x;
        $simple = $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'gst'] + $q(['bill_types' => ['Simple Receipt']])))->assertOk();
        $simple->assertSee('Shree Enterprise')->assertDontSee('Other Party');
        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'gst'] + $q()))->assertSee('Other Party');
        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'gst-billwise'] + $q(['scope' => 'year'])))->assertOk()->assertSee('Subtotal of 1011139')->assertSee('Year : 26-27');
        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'tds'] + $q()))->assertOk()->assertSee('8658 00 112 00');
        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'labour-cess'] + $q()))->assertOk()->assertSee('0230 - LABOUR CESS');
        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'ptax'] + $q()))->assertOk()->assertSee('0028 00 107 01');
        $this->actingAs($this->range)->get(route('reports.statutory', ['kind' => 'gst'] + $q()))->assertForbidden();
    }

    public function test_dbt_report_lists_beneficiary_vouchers_with_district_and_taluka_codes(): void
    {
        $distId = DB::table('districts')->insertGetId(['name' => 'Sabarkantha', 'district_code' => '5', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('talukas')->insert(['district_id' => $distId, 'name' => 'Idar', 'taluka_code' => '5', 'created_at' => now(), 'updated_at' => now()]);
        $this->v([
            'serial_number' => 10, 'entry_type' => 'Bene. Entry', 'bene_full_name' => 'Ramesh Patel', 'mobile_no' => '9876543210',
            'address' => 'Mudeti', 'district' => 'Sabarkantha', 'taluka' => 'Idar', 'sf_model_year' => 'DCP Nursery',
            'bene_application_date' => '2026-05-01', 'bene_application_sanctioned_date' => '2026-05-15',
            'payable_total_amount' => 14000, 'net_amount' => 14000, 'deduction_sgst' => 0, 'deduction_cgst' => 0, 'tds' => 0, 'total_deduction' => 0,
        ]);

        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'dbt', 'month' => 'Nov']))
            ->assertOk()
            ->assertSee('Beneficiary wise DBT Schemes Detail')
            ->assertSee('Ramesh Patel')
            ->assertSee('9876543210')
            ->assertSee('Sabarkantha')
            ->assertSee('14,000')
            ->assertSee('01-05-2026')
            ->assertSee('15-05-2026')
            ->assertSee('Rupees Fourteen Thousand Only');

        $this->actingAs($this->division)->get(route('reports.statutory', ['kind' => 'dbt', 'month' => 'Nov', 'scope' => 'year', 'export' => 'xlsx']))
            ->assertOk();
    }

    public function test_reconciliation_receipts_exclude_forest_deposits_and_expenditure_follows_the_months(): void
    {
        $fy = CurrentFinancialYear::id();
        foreach ([['Apr-26', 'અધર આઈટમ', 6000], ['Apr-26', 'ફોરેસ્ટ ડિપોઝીટ', 500000], ['May-26', 'ટેન્ડર ફી', 1500]] as [$m, $t, $a]) {
            DB::table('cash_accounts')->insert(['financial_year_id' => $fy, 'division_id' => $this->division->id, 'range_id' => $this->division->id, 'serial_number' => random_int(1, 9999), 'cash_account_month' => $m, 'recovery_type' => $t, 'amount' => $a]);
        }
        $r = $this->actingAs($this->division)->get(route('reports.reconciliation', ['kind' => 'receipt', 'month' => 'Nov']))->assertOk();
        $r->assertSee('0406-01-800-05')->assertSee('6,000')->assertSee('7,500')->assertDontSee('5,06,000');
        $e = $this->actingAs($this->division)->get(route('reports.reconciliation', ['kind' => 'exp', 'month' => 'Nov', 'bill_types' => ['Simple Receipt']]))->assertOk();
        $e->assertSee('Departmental Expenditure')->assertSee('4406/26')->assertSee('CAPITAL')->assertSee('2,36,000');
        $this->actingAs($this->division)->get(route('reports.reconciliation', ['kind' => 'certificate', 'month' => 'Nov']))->assertOk()->assertSee('પ્રમાણપત્ર')->assertSee('30/11/2026');
        $this->actingAs($this->division)->get(route('reports.reconciliation', ['kind' => 'forwarding', 'month' => 'Nov']))->assertOk()->assertSee('નિયંત્રણ અધિકારીશ્રી');
        $this->actingAs($this->division)->get(route('reports.reconciliation', ['kind' => 'nope', 'month' => 'Nov']))->assertNotFound();
    }

    public function test_form_53_cash_account_balances(): void
    {
        $fy = CurrentFinancialYear::id();
        DB::table('cash_accounts')->insert([['financial_year_id' => $fy, 'division_id' => $this->division->id, 'range_id' => $this->division->id, 'serial_number' => 1, 'cash_account_month' => 'Nov-26', 'recovery_type' => 'અધર આઈટમ', 'amount' => 1000],
            ['financial_year_id' => $fy, 'division_id' => $this->division->id, 'range_id' => $this->division->id, 'serial_number' => 2, 'cash_account_month' => 'Nov-26', 'recovery_type' => 'ફોરેસ્ટ ડિપોઝીટ', 'amount' => 4000]]);
        $r = $this->actingAs($this->division)->get(route('reports.cash-account', ['month' => 'Nov']))->assertOk();
        // expenditure 2,36,000 (demand 26, major 4406) less income tax 2,000 = cheques issued 2,34,000; remittance 1,000 + 4,000
        $r->assertSee('FORM No. 53 (Receipt Side)')->assertSee('FORM No. 53 (Debit Side)')->assertSee('2,34,000')->assertSee('26 Demand No. 4406')->assertSee('2,36,000')->assertSee('5,000')->assertSee('2,41,000');
        $this->assertSame($r->viewData('receiptTotal'), $r->viewData('debitTotal'));
        $this->actingAs($this->division)->get(route('reports.cash-account', ['month' => 'Nov', 'export' => 'xlsx']))->assertOk();
        $this->actingAs($this->range)->get(route('reports.cash-account'))->assertForbidden();
    }

    public function test_bill_tracking_has_one_line_per_bill(): void
    {
        $r = $this->actingAs($this->division)->get(route('reports.bill-tracking', ['month' => 'Nov']))->assertOk();
        $r->assertSee('November 2026 Bill Posting Details')->assertSee('133')->assertSee('2,36,000.00')->assertSee('2,34,000.00');   // net 2,30,400 + GST 3,600 = payable - TDS
        $this->actingAs($this->division)->get(route('reports.bill-tracking', ['month' => 'Nov', 'export' => 'xlsx']))->assertOk();
    }

    public function test_office_order_follows_the_sample_and_the_centre_lists_everything(): void
    {
        $o = $this->actingAs($this->division)->get(route('division.advices.office-order', [7, 'partywise' => 1]))->assertOk();
        $o->assertSee('Head:- 026-4406-01-101-10-00-C6')->assertSee('Partywise Payment Details')->assertSee('Passed for Payment')->assertSee('GPF Class-IV (9533)');
        $this->actingAs($this->division)->get(route('division.advices.office-order', 7))->assertOk()->assertDontSee('Partywise Payment Details');
        $this->actingAs($this->division)->get(route('reports.centre'))->assertRedirect(route('reports.index'));   // merged into the one reports page
        $c = $this->actingAs($this->division)->get(route('reports.index'))->assertOk();
        $c->assertSee('Reports &amp; Statements', false)->assertSee('Billwise Party Payment Report')->assertSee('Bill tracking report')->assertSee('Reconciliation - expenditure')->assertSee('Advice 7');
        $this->actingAs($this->range)->get(route('reports.centre'))->assertForbidden();
        $this->actingAs($this->division)->get(route('division.advices.detail-posting', 7))->assertOk()->assertSee('Head-wise posting');
    }
}
