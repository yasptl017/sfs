<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_dashboard(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_division_user_sees_omni_search_and_division_catalog(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_DIVISION]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Quick search');
        $response->assertSee('omniSearchInput');
        $response->assertSee('aria-label="Primary navigation"', false);
        $response->assertSee('Skip to main content');
        $response->assertSee('id="divisionVoucherEntryNavigation"', false);
        $response->assertSee('aria-controls="divisionVoucherEntryNavigationLinks"', false);
        $response->assertSee('Office Setup &amp; Reference Data', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertDontSee('href="#"', false);
        $response->assertSee('Start an entry');
        $response->assertSee('Tender Entry');
        $response->assertSee('Party Registration');
        $response->assertSee('WL Beneficiary Registration');
        $response->assertSee('Monthly Reports');
        $response->assertSee('Final Voucher Nos');
        $response->assertSee('Office Profile');
        $response->assertDontSee('5 Suites Active');
        $response->assertDontSee('40 statutory formats supported');
    }

    public function test_range_user_sees_omni_search_and_range_catalog(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RANGE]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Quick search');
        $response->assertSee('omniSearchInput');
        $response->assertSee('Range finance');
        $response->assertSee('id="rangeVoucherEntryNavigation"', false);
        $response->assertDontSee('href="#"', false);
        $response->assertSee('Start an entry');
        $response->assertSee('Voucher Entry');
        $response->assertDontSee('Recent range accounts');
        $response->assertSee('Voucher Print');
        $response->assertSee('Abstract Print');
        $response->assertSee('Work Order Print');
        $response->assertSee('Vavetar Plantation Register');
    }

    public function test_admin_user_sees_administrative_catalog_in_search(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Quick search');
        $response->assertSee('omniSearchInput');
        $response->assertSee('Division Accounts Administration');
        $response->assertSee('Budget Codes Master');
        $response->assertSee('Division administration');
        $response->assertSee('System administration');
        $response->assertSee('aria-controls=', false);
        $response->assertDontSee('href="#"', false);
        $response->assertDontSee('Report workspaces');
    }
}
