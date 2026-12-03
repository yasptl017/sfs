<?php

namespace Tests\Feature;

use App\Models\BudgetCode;
use App\Models\FinancialYear;
use App\Models\RangeLocation;
use App\Models\User;
use App\Support\YearSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Administrator opens the next year; offices must pay the yearly subscription; April is a grace month. */
class YearOpeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $division;

    private User $rangeA;

    private User $rangeB;

    private FinancialYear $current;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->current = FinancialYear::create(['code' => '2026-27', 'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31', 'is_current' => true]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->rangeA = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->rangeB = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $this->division->id]);
        BudgetCode::create(['financial_year_id' => $this->current->id, 'budget_code' => 'A3', 'scheme' => 'Divisional']);
        RangeLocation::create(['financial_year_id' => $this->current->id, 'range_id' => $this->rangeA->id, 'round' => 'R', 'beat' => 'B', 'place' => 'Plot 1', 'hectares' => 2]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function openNext(array $over = []): FinancialYear
    {
        $this->actingAs($this->admin)->post(route('admin.years.open'), array_merge(['carry' => ['budget_codes', 'places'], 'subscription_required' => 1, 'subscription_fee' => 5000], $over))->assertRedirect();

        return FinancialYear::where('code', '2027-28')->firstOrFail();
    }

    /** A write request in the given year (switching the year is always allowed, then any POST is checked). */
    private function writeAs(User $user, FinancialYear $fy)
    {
        return $this->actingAs($user)->withSession(['financial_year_id' => $fy->id])->postJson(route('division.final-voucher-cashbook.merge-schemes'), ['group_name' => 'G', 'schemes' => ['X']]);
    }

    public function test_admin_opens_the_next_year_with_carried_registers_and_april_grace(): void
    {
        $fy = $this->openNext();

        $this->assertSame('2027-04-01', $fy->starts_on->format('Y-m-d'));
        $this->assertSame('2028-03-31', $fy->ends_on->format('Y-m-d'));
        $this->assertSame('2027-04-30', YearSubscription::graceUntil($fy)->format('Y-m-d'));
        $this->assertTrue($fy->subscription_required);
        $this->assertFalse($fy->is_current, 'the new year becomes current only when the admin says so');
        $this->assertSame(1, BudgetCode::withoutGlobalScopes()->where('financial_year_id', $fy->id)->count());
        $this->assertSame(1, RangeLocation::withoutGlobalScopes()->where('financial_year_id', $fy->id)->where('place', 'Plot 1')->count());
        $this->assertSame(1, BudgetCode::withoutGlobalScopes()->where('financial_year_id', $this->current->id)->count(), 'the old year is untouched');
        $this->actingAs($this->admin)->get(route('admin.years.index', ['year' => $fy->id]))->assertOk()->assertSee('Subscriptions 2027-28')->assertSee('2028-29');
    }

    public function test_only_the_admin_opens_years_and_records_payments(): void
    {
        $this->actingAs($this->division)->post(route('admin.years.open'), [])->assertForbidden();
        $this->actingAs($this->rangeA)->get(route('admin.years.index'))->assertForbidden();
    }

    public function test_april_is_a_grace_month_then_unpaid_offices_become_read_only(): void
    {
        $fy = $this->openNext();

        Carbon::setTestNow('2027-04-20 10:00:00');
        $this->assertSame(YearSubscription::GRACE, YearSubscription::status($this->rangeA, $fy));
        $this->writeAs($this->division, $fy)->assertOk();

        Carbon::setTestNow('2027-05-02 10:00:00');
        $this->assertSame(YearSubscription::BLOCKED, YearSubscription::status($this->division, $fy));
        $this->writeAs($this->division, $fy)->assertStatus(402);
        $this->actingAs($this->division)->withSession(['financial_year_id' => $fy->id])->get(route('division.final-voucher-cashbook.index'))->assertOk()->assertSee('Read only');
        $this->assertSame(YearSubscription::FREE, YearSubscription::status($this->division, $this->current), 'years opened before the facility stay free');
    }

    public function test_payment_for_an_office_a_division_or_all_offices(): void
    {
        $fy = $this->openNext();
        Carbon::setTestNow('2027-06-01 10:00:00');

        $this->actingAs($this->admin)->post(route('admin.years.pay', $fy), ['scope' => 'office', 'office_id' => $this->rangeA->id, 'amount' => 5000, 'paid_on' => '2027-04-10', 'receipt_no' => 'R1'])->assertRedirect();
        $this->assertSame(YearSubscription::PAID, YearSubscription::status($this->rangeA, $fy));
        $this->assertSame(YearSubscription::BLOCKED, YearSubscription::status($this->rangeB, $fy));
        $this->assertSame(YearSubscription::BLOCKED, YearSubscription::status($this->division, $fy));

        $this->actingAs($this->admin)->post(route('admin.years.pay', $fy), ['scope' => 'division', 'office_id' => $this->division->id, 'paid_on' => '2027-05-20'])->assertRedirect();
        $this->assertSame(YearSubscription::PAID, YearSubscription::status($this->rangeB, $fy), 'a division payment covers its ranges');
        $this->assertSame(YearSubscription::PAID, YearSubscription::status($this->division, $fy));
        $this->writeAs($this->division, $fy)->assertOk();

        $other = User::factory()->create(['role' => 'range', 'name' => 'Other', 'division_id' => null]);
        $this->assertSame(YearSubscription::BLOCKED, YearSubscription::status($other, $fy));
        $this->actingAs($this->admin)->post(route('admin.years.pay', $fy), ['scope' => 'all', 'paid_on' => '2027-05-21'])->assertRedirect();
        $this->assertSame(YearSubscription::PAID, YearSubscription::status($other, $fy));

        $pid = DB::table('subscriptions')->where('scope', 'all')->value('id');
        $this->actingAs($this->admin)->delete(route('admin.years.payments.destroy', [$fy, $pid]))->assertRedirect();
        $this->assertSame(YearSubscription::BLOCKED, YearSubscription::status($other, $fy));
    }

    public function test_admin_can_make_the_new_year_current_and_change_the_grace_date(): void
    {
        $fy = $this->openNext();
        $this->actingAs($this->admin)->put(route('admin.years.update', $fy), ['subscription_required' => 1, 'grace_until' => '2027-05-15', 'make_current' => 1])->assertRedirect();

        $fy->refresh();
        $this->assertTrue($fy->is_current);
        $this->assertFalse($this->current->fresh()->is_current);
        $this->assertSame('2027-05-15', YearSubscription::graceUntil($fy)->format('Y-m-d'));
    }
}
