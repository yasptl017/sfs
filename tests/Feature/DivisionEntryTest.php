<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Division office enters vouchers and registrations for itself with the same screens a range uses. */
class DivisionEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_division_can_open_every_voucher_and_registration_entry_screen(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        User::factory()->create(['role' => 'range', 'division_id' => $division->id]);
        foreach (['tender-entries', 'free-entries', 'd-wager-salary-entries', 'd-wager-arrears-entries', 'sf-beneficiary-entries', 'wl-beneficiary-entries', 'bt-bill-entries'] as $type) {
            $this->actingAs($division)->get(route("finance.$type.create"))->assertOk();
        }
        foreach (['finance.registration.parties.index', 'finance.registration.party', 'finance.registration.wl-beneficiaries.index', 'finance.registration.wl-beneficiaries.create',
            'finance.registration.sf-beneficiaries.index', 'finance.registration.sf-beneficiaries.create', 'vehicles.index'] as $route) {
            $this->actingAs($division)->get(route($route))->assertOk();
        }
        $this->actingAs($division)->get(route('vouchers.index'))->assertOk()->assertSee(route('finance.tender-entries.create'), false)->assertSee(route('finance.bt-bill-entries.create'), false);
    }

    public function test_division_can_set_up_its_own_locations_but_not_another_offices(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        $stranger = User::factory()->create(['role' => 'range', 'division_id' => User::factory()->create(['role' => 'division'])->id]);
        $this->actingAs($division)->post(route('range-locations.store'), ['range_id' => $division->id, 'round' => 'HQ', 'beat' => 'HQ', 'place' => 'Nursery'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('range_locations', ['range_id' => $division->id, 'place' => 'Nursery']);
        $this->actingAs($division)->get(route('range-locations.index'))->assertOk()->assertSee('Nursery')->assertSee('Division');
        $this->actingAs($division)->post(route('range-locations.store'), ['range_id' => $stranger->id, 'round' => 'R', 'beat' => 'B', 'place' => 'P'])->assertSessionHasErrors('range_id');
    }
}
