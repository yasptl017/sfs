<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Finance\BankScheduleController;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bank schedules of an SNA advice: SBI / Gramin Bank / D.D. / NEFT. */
class BankScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        foreach ([['State Bank of India', 1000, '0001'], ['SBI', 2000, '0002'], ['Baroda Gujarat Gramin Bank', 3000, '0003'], ['HDFC Bank', 4000, '0004'], ['D.D.', 500, null]] as $i => [$bank, $net, $acc]) {
            Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Free Entry', 'serial_number' => $i + 1, 'budget_code' => 'S1', 'scheme' => 'S', 'class' => 'Class-2',
                'party_name' => "Party $i", 'bank_name' => $bank, 'account_no' => $acc, 'ifsc' => $acc ? 'IFSC000'.$i : null, 'advice_no' => 5001, 'advice_date' => '2026-11-24', 'ifms_bill_type' => 'SNA', 'bill_register_no' => '5001/2026-27',
                'payable_total_amount' => $net, 'net_amount' => $net, 'total_deduction' => 0, 'payment_mode' => 'SNA']);
        }
    }

    public function test_banks_are_grouped(): void
    {
        $g = fn ($b, $a = 'x', $i = 'y') => BankScheduleController::groupOf($b, $a, $i);
        $this->assertSame('SBI', $g('State Bank of India'));
        $this->assertSame('SBI', $g('SBI'));
        $this->assertSame('GRAMIN', $g('Baroda Gujarat Gramin Bank'));
        $this->assertSame('DD', $g('D.D.'));
        $this->assertSame('DD', $g('', '', ''));
        $this->assertSame('NEFT', $g('HDFC Bank'));
        $this->assertSame('NEFT', $g('Bank of Baroda'));
    }

    public function test_cheque_numbers_run_on_within_a_group_and_only_for_unnumbered_payments(): void
    {
        $this->actingAs($this->division)->post(route('division.advices.bank-schedule.assign', [5001, 'SBI']), ['start_no' => 100200, 'cheque_date' => '2026-11-30'])->assertRedirect();
        $this->assertSame('2026-11-30', \App\Models\Voucher::whereNotNull('cheque_no')->first()->cheque_date);
        $nos = Voucher::where('advice_no', 5001)->whereIn('bank_name', ['State Bank of India', 'SBI'])->orderBy('serial_number')->pluck('cheque_no')->all();
        $this->assertSame(['100200', '100201'], $nos);
        $this->actingAs($this->division)->postJson(route('division.advices.bank-schedule.assign', [5001, 'SBI']), ['start_no' => 5])->assertUnprocessable();
        $this->actingAs($this->division)->postJson(route('division.advices.bank-schedule.assign', [5001, 'NEFT']), ['start_no' => 5])->assertNotFound();
    }

    public function test_the_schedule_page_prints_with_the_remitter_and_exports(): void
    {
        $this->actingAs($this->division)->put(route('division.office-order-settings.save'), ['remitter_account_no' => '000987654321', 'accountant_name' => 'A. Patel', 'accountant_mobile' => '9876543210'])->assertRedirect();
        $this->actingAs($this->division)->get(route('division.advices.bank-schedule.print', [5001, 'NEFT']))->assertOk()->assertSee('000987654321')->assertSee('A. Patel')->assertSee('9876543210')->assertSee('4,000.00')->assertSee('Four Thousand Rupees Only');
        $this->actingAs($this->division)->get(route('division.advices.bank-schedule', 5001))->assertOk()->assertSee('Gramin Bank');
        $x = $this->actingAs($this->division)->get(route('division.advices.bank-schedule.print', [5001, 'SBI', 'export' => 'xlsx']))->assertOk();
        $this->assertStringContainsString('BankSchedule_SBI_Advice5001_', $x->headers->get('content-disposition'));
        $this->actingAs($this->division)->get(route('division.advices.bank-schedule.print', [5001, 'DD']))->assertOk();
    }

    public function test_it_is_only_for_sna_advices_and_the_division(): void
    {
        Voucher::where('advice_no', 5001)->update(['advice_no' => 7, 'payment_mode' => 'IFMS']);
        $this->actingAs($this->division)->get(route('division.advices.bank-schedule', 7))->assertNotFound();
        $this->actingAs($this->range)->get(route('division.advices.bank-schedule', 7))->assertForbidden();
    }
}
