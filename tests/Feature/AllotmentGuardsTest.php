<?php

namespace Tests\Feature;

use App\Models\AllotmentAdjustment;
use App\Models\AllotmentFromCircle;
use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\BudgetPosition;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Circle reductions, adjustment edits / deletes and range reductions can never leave an allotment below what is already committed. */
class AllotmentGuardsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    private BudgetCode $a;

    private BudgetCode $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->a = BudgetCode::create(['budget_code' => 'A1', 'scheme' => 'S', 'object_class' => 'Class-2', 'payment_mode' => 'IFMS']);
        $this->b = BudgetCode::create(['budget_code' => 'B1', 'scheme' => 'S', 'object_class' => 'Class-2', 'payment_mode' => 'IFMS']);
        $this->circle($this->a, 1000, '2026-04-01 10:00:00');
        $this->circle($this->b, 500, '2026-04-01 10:00:00');
    }

    private function circle(BudgetCode $b, float $amount, string $ts): AllotmentFromCircle
    {
        return AllotmentFromCircle::create(['division_id' => $this->division->id, 'budget_code_id' => $b->id, 'ledger_sr' => (int) AllotmentFromCircle::max('ledger_sr') + 1,
            'rate' => 1, 'target' => 1, 'amount' => $amount, 'allotment_date' => substr($ts, 0, 10), 'source_time_stamp' => $ts]);
    }

    private function toRange(BudgetCode $b, float $amount): void
    {
        DB::table('allotments_to_range')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->range->id,
            'budget_code_id' => $b->id, 'ledger_sr' => 1, 'target' => 0, 'amount' => $amount]);
    }

    public function test_a_lower_circle_restatement_cannot_go_below_what_ranges_hold(): void
    {
        $this->toRange($this->a, 600);
        $post = fn (float $amt) => $this->actingAs($this->division)->post(route('division.allotments-from-circle.store'), ['budget_code' => 'A1', 'allotment_date' => '2026-06-01', 'rate' => 1, 'target' => 1, 'allotment' => $amt]);

        $post(500)->assertSessionHasErrors('allotment');
        $this->assertSame(1000.0, BudgetPosition::for($this->division->id, $this->a->id)['circle']);
        $post(700)->assertSessionHasNoErrors();
        $this->assertSame(700.0, BudgetPosition::for($this->division->id, $this->a->id)['circle']);
    }

    public function test_editing_or_deleting_the_only_circle_entry_is_guarded(): void
    {
        $this->toRange($this->a, 600);
        $e = AllotmentFromCircle::where('budget_code_id', $this->a->id)->firstOrFail();
        $this->actingAs($this->division)->put(route('division.allotments-from-circle.update', $e), ['budget_code' => 'A1', 'allotment_date' => '2026-04-01', 'rate' => 1, 'target' => 1, 'allotment' => 599])->assertSessionHasErrors('allotment');
        $this->actingAs($this->division)->delete(route('division.allotments-from-circle.destroy', $e))->assertSessionHasErrors('allotment');
        $this->assertDatabaseHas('allotments_from_circle', ['id' => $e->id, 'amount' => 1000]);
        $this->actingAs($this->division)->put(route('division.allotments-from-circle.update', $e), ['budget_code' => 'A1', 'allotment_date' => '2026-04-01', 'rate' => 1, 'target' => 1, 'allotment' => 650])->assertSessionHasNoErrors();
    }

    public function test_a_transfer_cannot_be_removed_once_its_receiving_code_has_given_the_money_to_ranges(): void
    {
        $adj = AllotmentAdjustment::create(['division_id' => $this->division->id, 'from_budget_code_id' => $this->a->id, 'to_budget_code_id' => $this->b->id, 'ledger_sr' => 1, 'amount' => 300, 'source_time_stamp' => now()]);
        $this->toRange($this->b, 700);   // B holds 500 + 300 = 800, ranges have 700

        $this->actingAs($this->division)->delete(route('division.allotment-adjustments.destroy', $adj))->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('allotment_adjustments', ['id' => $adj->id]);
        $this->actingAs($this->division)->put(route('division.allotment-adjustments.update', $adj), ['from_budget_code_id' => $this->a->id, 'to_budget_code_id' => $this->b->id, 'amount' => 150])->assertSessionHasErrors('amount');
        $this->actingAs($this->division)->put(route('division.allotment-adjustments.update', $adj), ['from_budget_code_id' => $this->a->id, 'to_budget_code_id' => $this->b->id, 'amount' => 250])->assertSessionHasNoErrors();
    }

    public function test_a_range_reduction_cannot_go_below_what_the_range_has_billed(): void
    {
        $this->toRange($this->a, 600);
        Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => 1,
            'budget_code' => 'A1', 'payable_total_amount' => 400, 'payment_mode' => 'IFMS']);
        $reduce = fn (float $by) => $this->actingAs($this->division)->post(route('division.allotments-to-range.store'), ['budget_code_id' => $this->a->id, 'allocations' => [['range_id' => $this->range->id, 'allotment' => -$by]]]);

        $reduce(250)->assertStatus(422);   // 600 - 250 = 350 < 400 billed
        $reduce(200)->assertRedirect();     // 600 - 200 = 400 = billed
        $this->assertSame(400.0, (float) DB::table('allotments_to_range')->where('budget_code_id', $this->a->id)->sum('amount'));
    }

    public function test_division_totals_agree_because_transfers_only_move_money(): void
    {
        AllotmentAdjustment::create(['division_id' => $this->division->id, 'from_budget_code_id' => $this->a->id, 'to_budget_code_id' => $this->b->id, 'ledger_sr' => 1, 'amount' => 300, 'source_time_stamp' => now()]);
        $t = BudgetPosition::divisionTotals($this->division->id);
        $this->assertSame(1500.0, $t['circle']);
        $this->assertSame(0.0, $t['difference']);
        $this->actingAs($this->division)->get(route('division.allotment-adjustments.index'))->assertOk()->assertSee('Check: sum of Circle allotments');
    }
}
