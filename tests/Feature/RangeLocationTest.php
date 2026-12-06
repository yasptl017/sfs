<?php

namespace Tests\Feature;

use App\Models\RangeLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RangeLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_place_name_is_unique_across_the_division_but_dash_may_repeat(): void
    {
        $d = User::factory()->create(['role' => 'division']);
        $a = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $d->id]);
        $b = User::factory()->create(['role' => 'range', 'name' => 'Modasa', 'division_id' => $d->id]);
        $other = User::factory()->create(['role' => 'division']);
        $o = User::factory()->create(['role' => 'range', 'name' => 'Elsewhere', 'division_id' => $other->id]);
        $row = fn (User $r, string $place) => ['range_id' => $r->id, 'round' => 'R', 'beat' => 'B', 'place' => $place];

        $this->actingAs($d)->post(route('range-locations.store'), $row($a, 'Plot 55'))->assertSessionHasNoErrors();
        $this->actingAs($d)->post(route('range-locations.store'), $row($b, ' plot 55 '))->assertSessionHasErrors('place');   // another range, same name, different case / spaces
        $this->actingAs($d)->post(route('range-locations.store'), $row($b, '-'))->assertSessionHasNoErrors();
        $this->actingAs($d)->post(route('range-locations.store'), $row($a, '-'))->assertSessionHasNoErrors();
        $this->assertSame(3, RangeLocation::count());

        $other_division_ok = RangeLocation::create($row($o, 'Plot 55'));   // a different division may use the same name
        $this->assertNotNull($other_division_ok->id);

        // editing a place without renaming it is not a clash with itself
        $mine = RangeLocation::where('place', 'Plot 55')->where('range_id', $a->id)->firstOrFail();
        $this->actingAs($d)->put(route('range-locations.update', $mine), $row($a, 'Plot 55') + ['hectares' => 2])->assertSessionHasNoErrors();
    }
}
