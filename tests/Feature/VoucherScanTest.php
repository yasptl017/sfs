<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherScanTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $scanner;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->division = User::factory()->create(['role' => 'division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        $this->scanner = User::factory()->create(['role' => 'scanner', 'division_id' => $this->division->id]);
    }

    private function voucher(array $o = []): Voucher
    {
        return Voucher::create(array_merge(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $this->range->id, 'range_name' => 'Idar', 'entry_type' => 'Tender Entry', 'serial_number' => 1, 'unique_code' => '107/1',
            'budget_code' => 'A1', 'party_name' => 'Party One', 'payable_total_amount' => 500, 'net_amount' => 480, 'received_at_division' => 'Not Received'], $o));
    }

    public function test_scanner_finds_a_voucher_and_marks_it_received(): void
    {
        $v = $this->voucher();
        $this->actingAs($this->scanner)->get(route('dashboard'))->assertRedirect(route('scan.index'));
        $this->actingAs($this->scanner)->post(route('scan.lookup'), ['code' => '107/1'])->assertRedirect(route('scan.index', ['code' => '107/1']));
        $this->actingAs($this->scanner)->get(route('scan.index', ['code' => '107/1']))->assertOk()->assertSee('Party One')->assertSee('Mark received at Division')->assertSee('Treasury voucher no.')->assertSee('ePayment code');

        $this->actingAs($this->scanner)->post(route('scan.mark'), ['code' => '107/1'])->assertRedirect(route('scan.index', ['code' => '107/1']));
        $this->assertSame('Received', $v->fresh()->received_at_division);
        $this->assertDatabaseHas('voucher_versions', ['voucher_id' => $v->id, 'version_kind' => 'advice:received']);
        $this->actingAs($this->scanner)->get(route('scan.index', ['code' => '107/1']))->assertSee('Received in this session')->assertDontSee('Mark received at Division');
    }

    public function test_unknown_rejected_and_recalculation_vouchers_cannot_be_received(): void
    {
        $this->voucher(['unique_code' => 'R/1', 'rejected_reason' => 'wrong']);
        $this->voucher(['unique_code' => 'N/1', 'serial_number' => 2, 'needs_recalculation' => true]);
        $this->actingAs($this->scanner)->get(route('scan.index', ['code' => 'nope']))->assertOk()->assertSee('No voucher with the code');
        $this->actingAs($this->scanner)->post(route('scan.mark'), ['code' => 'R/1'])->assertSessionHasErrors('code');
        $this->actingAs($this->scanner)->post(route('scan.mark'), ['code' => 'N/1'])->assertSessionHasErrors('code');
        $this->assertSame(0, Voucher::where('received_at_division', 'Received')->count());
    }

    public function test_scanner_sees_only_its_divisions_vouchers_and_nothing_else_in_the_app(): void
    {
        $other = User::factory()->create(['role' => 'division']);
        $r2 = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $other->id]);
        $this->voucher(['unique_code' => 'X/1', 'range_id' => $r2->id, 'range_name' => 'Modasa']);
        $this->actingAs($this->scanner)->post(route('scan.mark'), ['code' => 'X/1'])->assertSessionHasErrors('code');
        foreach (['vouchers.index', 'reports.position', 'ranges.index', 'division.advices.index'] as $name) {
            $this->actingAs($this->scanner)->get(route($name))->assertRedirect(route('scan.index'));
        }
    }

    public function test_division_can_scan_and_manages_scanner_logins(): void
    {
        $this->voucher();
        $this->actingAs($this->division)->post(route('scan.mark'), ['code' => '107/1'])->assertRedirect();
        $this->actingAs($this->range)->get(route('scan.index'))->assertForbidden();

        $this->actingAs($this->division)->post(route('scanner-logins.store'), ['name' => 'Clerk', 'username' => 'clerk1', 'password' => 'abcd', 'password_confirmation' => 'abcd'])->assertRedirect();
        $s = User::where('username', 'clerk1')->first();
        $this->assertSame([User::ROLE_SCANNER, $this->division->id], [$s->role, $s->division_id]);
        $this->actingAs($this->division)->get(route('scanner-logins.index'))->assertOk()->assertSee('clerk1');
        $this->actingAs($this->division)->put(route('scanner-logins.update', $s))->assertRedirect();
        $this->assertFalse((bool) $s->fresh()->is_active);
        $this->actingAs($this->range)->post(route('scanner-logins.store'), ['name' => 'x', 'username' => 'x1', 'password' => 'abcd', 'password_confirmation' => 'abcd'])->assertForbidden();
    }
}
