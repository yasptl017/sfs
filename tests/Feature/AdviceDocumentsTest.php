<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\AmountInWords;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Office order (હુકમ) and the Treasury Payment reports of an advice. */
class AdviceDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->v(['serial_number' => 1, 'payable_total_amount' => 11800, 'deduction_sgst' => 90, 'deduction_cgst' => 90, 'tds' => 100, 'deduction_labour_cess' => 20, 'gpf' => 50, 'group_insurance' => 10, 'total_deduction' => 360, 'net_amount' => 11440, 'edp_code' => '5301', 'gst_challan_no' => 'GC9']);
        $this->v(['serial_number' => 2, 'payable_total_amount' => 5000, 'total_deduction' => 0, 'net_amount' => 5000, 'edp_code' => '0201', 'account_no' => '000123456789']);
    }

    private function v(array $o): Voucher
    {
        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'budget_code' => 'A3', 'scheme' => 'S', 'class' => 'Class-2',
            'party_code' => 'P', 'party_name' => 'Mira Petroleum', 'advice_no' => 5, 'advice_date' => '2026-11-24', 'ifms_bill_type' => 'Simple Receipt', 'bill_register_no' => '5/2026-27', 'bill_order_outward_no' => 'OW/55', 'payment_mode' => 'IFMS'], $o));
    }

    public function test_amounts_in_words_use_the_indian_system(): void
    {
        $this->assertSame('Sixteen Thousand Eight Hundred Rupees Only', AmountInWords::rupees(16800));
        $this->assertSame('Twelve Lakh Thirty Four Thousand Five Hundred Sixty Seven Rupees and Fifty Paise Only', AmountInWords::rupees(1234567.5));
        $this->assertSame('Three Crore Rupees Only', AmountInWords::rupees(30000000));
    }

    public function test_the_office_order_lists_each_statutory_line_and_ties_to_the_payable_total(): void
    {
        $r = $this->actingAs($this->division)->get(route('division.advices.office-order', 5))->assertOk();
        $r->assertSee('Party Name - As Per Attach list')->assertSee('Reserve Bank of India (GST)')->assertSee('9528')->assertSee('9510')->assertSee('9533')->assertSee('9534')
            ->assertSee('16,800.00')->assertSee('Sixteen Thousand Eight Hundred Rupees Only')->assertSee('OW/55')->assertSee('5301')->assertSee('0201')->assertSee('Passed for Payment');
        $this->assertTrue($r->viewData('tied'));
        $this->assertSame(16800.0, $r->viewData('grand'));
        $this->assertSame(16440.0, $r->viewData('lines')[0]['amount'], 'party line = net total');
    }

    public function test_merged_gst_adds_the_gst_to_the_party_line(): void
    {
        $r = $this->actingAs($this->division)->get(route('division.advices.office-order', ['adviceNo' => 5, 'gst_challan_display' => 'merged_with_party']))->assertOk();
        $this->assertSame(16620.0, $r->viewData('lines')[0]['amount']);
        $this->assertTrue($r->viewData('tied'));
        $r->assertDontSee('Reserve Bank of India (GST)');
    }

    public function test_the_stamp_and_sign_counts_follow_the_settings(): void
    {
        $this->actingAs($this->division)->put(route('division.office-order-settings.save'), ['recipient_type' => 'treasury_officer', 'dcf_stamp_count' => 2, 'account_branch_sign_count' => 0, 'gst_challan_display' => 'separate', 'subject_text' => 'Test subject'])->assertRedirect();
        $html = $this->actingAs($this->division)->get(route('division.advices.office-order', 5))->assertOk()->assertSee('તિજોરી અધિકારીશ્રી')->assertSee('Test subject')->assertSee('સવિનય રવાના')->getContent();
        $this->assertSame(2, substr_count($html, 'class="stamp">નાયબ વન સંરક્ષક'));
        $this->assertSame(0, substr_count($html, 'class="stamp">ખાતા શાખા'));
    }

    public function test_the_treasury_payment_report_has_a_gst_row_totals_and_keeps_account_numbers_as_text(): void
    {
        $r = $this->actingAs($this->division)->get(route('division.advices.treasury-payment', 5))->assertOk()->assertSee('Treasury Payment Report')->assertSee('000123456789')->assertSee('Challan GC9');
        $this->assertSame(16800.0, $r->viewData('totals')['payable']);
        $this->assertSame(16620.0, $r->viewData('totals')['net'], 'net of the vouchers + the GST paid through the challan row');

        $range = $this->actingAs($this->division)->get(route('division.advices.treasury-payment', ['adviceNo' => 5, 'by' => 'range']))->assertOk()->assertSee('Range-wise Treasury Payment Report')->assertSee('Total Idar');
        $this->assertCount(4, $range->viewData('rows'));
    }

    public function test_the_treasury_payment_report_exports_to_excel_and_csv(): void
    {
        $x = $this->actingAs($this->division)->get(route('division.advices.treasury-payment', ['adviceNo' => 5, 'export' => 'xlsx']))->assertOk();
        $this->assertStringContainsString('spreadsheetml', $x->headers->get('content-type'));
        $csv = $this->actingAs($this->division)->get(route('division.advices.treasury-payment', ['adviceNo' => 5, 'export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('000123456789', $csv);
    }

    public function test_only_the_division_may_open_them(): void
    {
        $this->actingAs($this->range)->get(route('division.advices.office-order', 5))->assertForbidden();
        $this->actingAs($this->range)->get(route('division.advices.treasury-payment', 5))->assertForbidden();
        $this->actingAs($this->division)->get(route('division.advices.office-order', 999))->assertNotFound();
    }
}
