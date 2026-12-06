<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalNumbersMonthWideTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
    }

    private function approved(int $sr, int $advice, string $type, string $status = 'Approved', string $mode = 'IFMS'): Voucher
    {
        return Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => $sr, 'budget_code' => 'A1',
            'party_name' => 'P', 'payable_total_amount' => 100, 'net_amount' => 100, 'payment_mode' => $mode, 'received_at_division' => 'Received', 'advice_no' => $advice, 'advice_date' => '2026-06-05', 'ifms_bill_type' => $type,
            'treasury_status' => $status, 'treasury_approval_date' => $status === 'Approved' ? '2026-06-20' : null, 'treasury_approval_month' => $status === 'Approved' ? 'Jun' : null, 'treasury_voucher_no' => $status === 'Approved' ? "T$sr" : null]);
    }

    public function test_numbering_one_ifms_advice_numbers_every_ifms_voucher_of_the_month_together(): void
    {
        $a = $this->approved(1, 1, 'Simple Receipt');
        $b = $this->approved(2, 2, 'Contingency');
        $c = $this->approved(3, 3, 'Simple Receipt');
        $sna = $this->approved(4, 5001, 'SNA', 'Approved', 'SNA');

        $this->actingAs($this->division)->post(route('division.advices.final', 2))->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, '3 voucher(s)') && str_contains($m, 'together'));
        $this->assertSame(['SR-1', 'CONT-1', 'SR-2'], [$a->fresh()->voucher_no_final, $b->fresh()->voucher_no_final, $c->fresh()->voucher_no_final]);   // all IFMS of June, not only advice 2
        $this->assertNull($sna->fresh()->voucher_no_final);                                                                                          // SNA is its own batch

        $this->actingAs($this->division)->post(route('division.advices.final', 2))->assertSessionHas('status', fn ($m) => str_contains($m, 'Nothing to number'));
        $this->actingAs($this->division)->post(route('division.advices.final', 5001))->assertRedirect();
        $this->assertSame('SNA-1', $sna->fresh()->voucher_no_final);
    }

    public function test_an_advice_not_approved_by_the_treasury_cannot_be_numbered(): void
    {
        $this->approved(1, 1, 'Simple Receipt');
        $p = $this->approved(2, 2, 'Contingency', 'Pending');
        $this->actingAs($this->division)->post(route('division.advices.final', 2))->assertStatus(422);
        $this->assertNull($p->fresh()->voucher_no_final);
    }
}
