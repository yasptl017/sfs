<?php

use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
    $range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);

    BudgetCode::create(['budget_code' => 'A3', 'scheme' => '10- FST- 8 Community Forestry Scheme', 'operating_head' => '4406/26 Capital', 'object_class' => 'Class-6', 'object_code' => '5300', 'description' => '5300 Major Works', 'payment_mode' => 'IFMS', 'rate' => 1, 'major_head' => '4406', 'demand_no' => '26']);

    Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => 1,
        'budget_code' => 'A3', 'scheme' => '10- FST- 8 Community Forestry Scheme', 'class' => 'Class-6', 'model' => 'Harit Van Path Plantation', 'party_name' => 'Shree Enterprise', 'account_no' => '123',
        'payable_total_amount' => 118000, 'deduction_sgst' => 900, 'deduction_cgst' => 900, 'tds' => 1000, 'total_deduction' => 2800, 'net_amount' => 115200, 'voucher_no_final' => 'SR-1', 'epayment_code' => 'EP-7',
        'bill_register_no' => '133/2026-27', 'payment_mode' => 'IFMS', 'ifms_bill_type' => 'Simple Receipt', 'treasury_status' => 'Approved', 'treasury_approval_date' => '2026-11-10', 'treasury_approval_month' => 'Nov', 'treasury_voucher_no' => '4']);

    $this->print = fn (string $type) => $this->actingAs($this->division)->get(route('division.final-voucher-cashbook.print', ['report_type' => $type, 'month' => 'Nov']));
});

it('prints Form 35 under the budget head block with totals', function () {
    ($this->print)('form_35')->assertOk()->assertSee('Demand No.:')->assertSee('SR-1')->assertSee('Scheme Total:')->assertSee('1,18,000');
    ($this->print)('vouchers_sorted')->assertOk()->assertSee('Do not send this report to A.G. Office')->assertSee('Grand Total');
});

it('credits the e-payment and each recovery in the cash book', function () {
    ($this->print)('cashbook_credit')->assertOk()->assertSee('EP-7')->assertSee('1,15,200')->assertSee('9510 I.Tax')->assertSee('GST')->assertSee('1,800');
    ($this->print)('cashbook_debit')->assertOk()->assertSee('હાથ પરની રોકડ સીલક...')->assertSee('Shree Enterprise');
});

it('prints the cash book covers', function (string $type, string $text) {
    ($this->print)($type)->assertOk()->assertSee($text);
})->with([
    ['cashbook_title', 'Computerised Cashbook'],
    ['cashbook_sticker', 'Computerised Cashbook'],
    ['cashbook_certificate', 'પ્રમાણ પત્ર'],
]);

it('lays out Form 63 with the total in words', function () {
    $this->actingAs($this->division)->get(route('division.monthly-reports.print', ['report_type' => 'epayment_report', 'month' => 'Nov']))
        ->assertOk()->assertSee('Form: 63 : Schedule of E-Payment during the Month of November-2026')->assertSee('Rupees One Lakh')->assertSee('30/11/2026');
});

it('credits and lists the departmental receipts of the month, leaving out those dated after it', function () {
    $row = ['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->division->id, 'cash_account_month' => 'Nov-26', 'designation' => 'D.C.F', 'round_range' => 'Division', 'recovery_type' => 'ટેન્ડર ફી'];
    DB::table('cash_accounts')->insert($row + ['serial_number' => 1, 'details_of_recovery' => 'Tender form fee', 'recovery_date' => '2026-11-05', 'amount' => 1800]);
    DB::table('cash_accounts')->insert($row + ['serial_number' => 2, 'details_of_recovery' => 'Entered early', 'recovery_date' => '2026-12-05', 'amount' => 500]);

    foreach (['cashbook_credit', 'cashbook_debit'] as $side) {
        ($this->print)($side)->assertOk()->assertSee('Tender form fee')->assertSee('800- (05) Other Receipts')->assertSee('D.C.F - Division')->assertDontSee('Entered early')->assertSee('are dated after 30/11/2026');
    }
    ($this->print)('cashbook_debit')->assertSee('1,19,800');
});
