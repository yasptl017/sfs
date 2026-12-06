<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoucherUnlockTest extends TestCase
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

    private function voucher(array $over = []): Voucher
    {
        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => Voucher::count() + 1,
            'budget_code' => 'A1', 'party_code' => 'P', 'party_name' => 'Party', 'payable_total_amount' => 100, 'net_amount' => 100, 'received_at_division' => 'Received', 'unique_code' => 'U/'.(Voucher::count() + 1)], $over));
    }

    public function test_division_sends_a_received_voucher_back_so_the_range_can_edit_it_again(): void
    {
        $v = $this->voucher();
        $this->actingAs($this->range)->get(route('finance.tender-entries.edit', $v))->assertForbidden();   // locked once received

        $this->actingAs($this->division)->post(route('vouchers.unlock', $v), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->division)->post(route('vouchers.unlock', $v), ['reason' => 'Wrong bill date'])->assertRedirect();
        $v->refresh();
        $this->assertSame(['Not Received', 'Sent back for correction: Wrong bill date'], [$v->received_at_division, $v->remark_by_division]);
        $this->assertSame(1, DB::table('voucher_versions')->where('voucher_id', $v->id)->where('version_kind', 'advice:unlocked')->count());
        $this->actingAs($this->range)->get(route('finance.tender-entries.edit', $v))->assertOk();   // the range can correct it now
        $this->actingAs($this->range)->get(route('vouchers.show', $v))->assertOk()->assertSee('Sent back for correction: Wrong bill date');
    }

    public function test_only_received_vouchers_without_an_advice_can_be_unlocked_and_only_by_the_division(): void
    {
        $inAdvice = $this->voucher(['advice_no' => 5]);
        $notReceived = $this->voucher(['received_at_division' => 'Not Received']);
        $rejected = $this->voucher(['rejected_reason' => 'x']);
        foreach ([$inAdvice, $notReceived, $rejected] as $v) {
            $this->actingAs($this->division)->post(route('vouchers.unlock', $v), ['reason' => 'r'])->assertSessionHasErrors('reason');
        }
        $this->assertSame('Received', $inAdvice->fresh()->received_at_division);
        $ok = $this->voucher();
        $this->actingAs($this->range)->post(route('vouchers.unlock', $ok), ['reason' => 'r'])->assertForbidden();
        $scanner = User::factory()->create(['role' => 'scanner', 'division_id' => $this->division->id]);
        $this->actingAs($scanner)->post(route('vouchers.unlock', $ok), ['reason' => 'r'])->assertRedirect(route('scan.index'));   // a scanner login cannot unlock
        $this->assertSame('Received', $ok->fresh()->received_at_division);
        $other = User::factory()->create(['role' => 'division']);
        $this->actingAs($other)->post(route('vouchers.unlock', $ok), ['reason' => 'r'])->assertNotFound();   // another division's voucher
    }

    public function test_the_unlock_button_shows_to_the_division_only_where_it_applies(): void
    {
        $v = $this->voucher();
        $this->actingAs($this->division)->get(route('vouchers.show', $v))->assertSee('Unlock for correction');
        $this->actingAs($this->range)->get(route('vouchers.show', $v))->assertDontSee('Unlock for correction');
        $v->forceFill(['advice_no' => 9])->save();
        $this->actingAs($this->division)->get(route('vouchers.show', $v))->assertDontSee('Unlock for correction');
        $w = $this->voucher();
        $this->actingAs($this->division)->get(route('scan.index', ['code' => $w->unique_code]))->assertOk()->assertSee('Unlock for correction');
    }
}
