<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use App\Support\PartyLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PartyLimitTest extends TestCase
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

    private function voucher(string $code, float $amount, ?string $rejected = null): Voucher
    {
        return Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => Voucher::count() + 1,
            'budget_code' => 'A1', 'party_code' => $code, 'party_name' => 'Party '.$code, 'payable_total_amount' => $amount, 'net_amount' => $amount, 'rejected_reason' => $rejected]);
    }

    public function test_default_and_individual_limits_decide_status(): void
    {
        $fy = CurrentFinancialYear::id();
        $this->voucher('P1', 600);
        $this->voucher('P1', 500);
        $this->voucher('P2', 950);
        $this->voucher('P3', 9999, 'rejected');   // rejected vouchers do not count
        $this->actingAs($this->division)->post(route('party-limits.default'), ['default_limit' => 1000])->assertRedirect();
        $by = PartyLimits::rows($this->division, $fy)->keyBy('party_code');
        $this->assertSame(['Over limit', 'Near limit'], [$by['P1']['status'], $by['P2']['status']]);
        $this->assertArrayNotHasKey('P3', $by->all());

        $this->actingAs($this->division)->post(route('party-limits.party'), ['party_code' => 'P1', 'party_name' => 'Party P1', 'limit_amount' => 5000, 'remark' => 'new work order'])->assertRedirect();
        $this->assertSame('Within limit', PartyLimits::rows($this->division, $fy)->keyBy('party_code')['P1']['status']);
        $this->actingAs($this->division)->post(route('party-limits.reset'), ['party_code' => 'P1']);
        $this->assertSame('Over limit', PartyLimits::rows($this->division, $fy)->keyBy('party_code')['P1']['status']);
        $this->assertSame(['updated', 'created', 'deleted'], DB::table('register_changes')->where('register_key', 'party-limit')->orderBy('id')->pluck('action')->all());
    }

    public function test_dashboard_notifies_division_and_range_cannot_change_limits(): void
    {
        $this->voucher('P1', 2000);
        DB::table('party_limit_settings')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'default_limit' => 1000]);
        $this->actingAs($this->division)->get(route('dashboard'))->assertOk()->assertSee('over the yearly payment limit');
        $this->actingAs($this->division)->get(route('party-limits.index'))->assertOk()->assertSee('Over limit')->assertSee('Party P1');
        $this->actingAs($this->range)->get(route('party-limits.index'))->assertForbidden();
        $this->actingAs($this->range)->post(route('party-limits.default'), ['default_limit' => 1])->assertForbidden();
    }

    public function test_no_limit_means_unrestricted(): void
    {
        $this->voucher('P1', 5_000_000);
        $row = PartyLimits::rows($this->division, CurrentFinancialYear::id())->first();
        $this->assertSame(['No limit', null], [$row['status'], $row['limit']]);
        $this->assertNull(PartyLimits::limitFor($this->division->id, CurrentFinancialYear::id(), 'P1'));
    }
}
