<?php

namespace Tests\Feature;

use App\Models\BudgetCode;
use App\Models\User;
use App\Models\Voucher;
use App\Support\RoleSwitch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** A division user works as one of its ranges ("Switch role"); the switch and every change are logged for the administrator only. */
class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $division;

    private User $rangeA;

    private User $otherRange;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-02 05:00:00');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->rangeA = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $otherDivision = User::factory()->create(['role' => 'division', 'name' => 'Other division']);
        $this->otherRange = User::factory()->create(['role' => 'range', 'name' => 'Elsewhere', 'division_id' => $otherDivision->id]);
        BudgetCode::create(['budget_code' => 'A3', 'scheme' => '02- Divisional', 'object_class' => 'Class-2', 'model' => '1300- OE', 'scheme_year' => '2026-27', 'payment_mode' => 'IFMS']);
        DB::table('allotments_to_range')->insert(['financial_year_id' => \App\Support\CurrentFinancialYear::id(), 'division_id' => $this->division->id, 'range_id' => $this->rangeA->id,
            'budget_code_id' => BudgetCode::where('budget_code', 'A3')->value('id'), 'amount' => 1000000]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function voucher(array $v = []): array
    {
        return ['v' => array_merge(['entry_month' => 'Jun', 'budget_code' => 'A3', 'party_code' => 'P1', 'party_name' => 'Test Party', 'approved_percent' => 100], $v),
            'items' => [['description' => 'Work', 'quantity' => 10, 'rate' => 50]]];
    }

    public function test_a_division_user_works_as_its_range_and_returns(): void
    {
        $this->actingAs($this->division)->get(route('dashboard'))->assertOk()->assertSee('Switch role')->assertSee('Idar')->assertDontSee('Elsewhere');

        $this->post(route('role-switch.start'), ['range_id' => $this->rangeA->id])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->rangeA);
        $this->get(route('dashboard'))->assertOk()->assertSee('Switched role')->assertSee('Return to Division');

        $s = DB::table('role_switches')->first();
        $this->assertSame([$this->division->id, $this->rangeA->id], [(int) $s->user_id, (int) $s->range_id]);
        $this->assertNull($s->ended_at);

        Carbon::setTestNow('2026-12-02 05:20:00');
        $this->post(route('role-switch.stop'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->division);
        $s = DB::table('role_switches')->first();
        $this->assertSame('2026-12-02 05:20:00', Carbon::parse($s->ended_at)->format('Y-m-d H:i:s'));
        $this->assertSame('returned', $s->end_reason);
    }

    public function test_only_a_division_user_and_only_to_its_own_active_ranges(): void
    {
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->otherRange->id])->assertForbidden();
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->admin->id])->assertForbidden();
        $this->rangeA->forceFill(['is_active' => false])->save();
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id])->assertForbidden();
        $this->actingAs($this->otherRange)->post(route('role-switch.start'), ['range_id' => $this->otherRange->id])->assertForbidden();
        $this->actingAs($this->admin)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id])->assertForbidden();
        $this->assertSame(0, DB::table('role_switches')->count());
    }

    public function test_every_change_made_while_switched_is_logged_with_old_and_new_values(): void
    {
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id]);
        $this->post(route('finance.tender-entries.store'), $this->voucher())->assertRedirect();
        $voucher = Voucher::firstOrFail();
        $this->assertSame($this->rangeA->id, (int) $voucher->range_id, 'the voucher belongs to the range, as if the range had entered it');

        $this->put(route('finance.tender-entries.update', $voucher), $this->voucher(['party_name' => 'Changed Party']))->assertRedirect();
        $this->delete(route('finance.tender-entries.destroy', $voucher))->assertRedirect();

        $log = DB::table('role_switch_changes')->orderBy('id')->get();
        $this->assertSame(3, $log->where('kind', 'request')->count(), 'three saves');
        $this->assertSame('finance.tender-entries.store', $log->firstWhere('kind', 'request')->route_name);
        $this->assertStringContainsString('Test Party', $log->firstWhere('kind', 'request')->new_values);
        $this->assertTrue($log->contains(fn ($c) => $c->kind === 'created' && $c->table_name === 'vouchers' && (int) $c->record_id === $voucher->id));
        $upd = $log->first(fn ($c) => $c->kind === 'updated' && $c->table_name === 'vouchers' && str_contains((string) $c->new_values, 'Changed Party'));
        $this->assertNotNull($upd);
        $this->assertSame('Test Party', json_decode($upd->old_values, true)['party_name']);
        $this->assertTrue($log->contains(fn ($c) => $c->kind === 'deleted' && $c->table_name === 'vouchers'));

        // without a switch nothing is logged
        $this->post(route('role-switch.stop'));
        $n = DB::table('role_switch_changes')->count();
        $this->actingAs($this->rangeA)->post(route('finance.tender-entries.store'), $this->voucher())->assertRedirect();
        $this->assertSame($n, DB::table('role_switch_changes')->count());
    }

    public function test_password_change_and_a_second_switch_are_blocked_while_switched(): void
    {
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id]);
        $hash = $this->rangeA->fresh()->password;
        $this->put(route('password.update'), ['current_password' => 'password', 'password' => 'NewPass#2026', 'password_confirmation' => 'NewPass#2026'])->assertRedirect();
        $this->assertSame($hash, $this->rangeA->fresh()->password);
        $this->post(route('role-switch.start'), ['range_id' => $this->rangeA->id])->assertRedirect();
        $this->assertSame(1, DB::table('role_switches')->count());
        $this->assertAuthenticatedAs($this->rangeA);
    }

    public function test_logout_ends_the_switch_and_a_forgotten_switch_is_closed_at_the_next_login(): void
    {
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id]);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('logout', DB::table('role_switches')->value('end_reason'));

        // a switch left open (browser closed): closed when the division user signs in again
        DB::table('role_switches')->insert(['user_id' => $this->division->id, 'range_id' => $this->rangeA->id, 'started_at' => now()->subHour(), 'created_at' => now(), 'updated_at' => now()]);
        $this->division->forceFill(['username' => 'division', 'password' => 'secret-pass'])->save();
        $this->post(route('login.store'), ['username' => 'division', 'password' => 'secret-pass'])->assertRedirect();
        $this->assertSame(0, DB::table('role_switches')->whereNull('ended_at')->count());
        $this->assertSame('session expired', DB::table('role_switches')->orderByDesc('id')->value('end_reason'));
    }

    public function test_only_the_admin_sees_the_log(): void
    {
        $this->actingAs($this->division)->post(route('role-switch.start'), ['range_id' => $this->rangeA->id]);
        $this->post(route('finance.tender-entries.store'), $this->voucher())->assertRedirect();
        $this->get(route('admin.role-switches.index'))->assertForbidden();
        $this->post(route('role-switch.stop'));
        $id = DB::table('role_switches')->value('id');

        $this->actingAs($this->division)->get(route('admin.role-switches.index'))->assertForbidden();
        $this->actingAs($this->rangeA)->get(route('admin.role-switches.show', $id))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.role-switches.index'))->assertOk()->assertSee('Idar')->assertSee('Returned')->assertSee('10:30:00');
        $this->actingAs($this->admin)->get(route('admin.role-switches.show', $id))->assertOk()->assertSee('Saved form')->assertSee('Created')->assertSee('vouchers');
        $this->actingAs($this->admin)->get(route('admin.role-switches.index', ['range' => $this->otherRange->id]))->assertOk()->assertSee('No role switches recorded');
    }
}
