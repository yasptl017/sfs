<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_sor_rate_in_force_on_the_work_order_date_and_other_rate_lists(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        $r1 = User::factory()->create(['role' => 'range', 'division_id' => $division->id]);
        $r2 = User::factory()->create(['role' => 'range', 'division_id' => $division->id]);
        $fy = CurrentFinancialYear::id();
        $sor = DB::table('sor_items')->insertGetId(['financial_year_id' => $fy, 'divi_code' => 'SN/1', 'particular' => 'Digging', 'unit' => 'cum']);
        DB::table('sor_rates')->insert([['sor_item_id' => $sor, 'effective_from' => '2026-04-01', 'rate' => 100, 'source_col' => 1], ['sor_item_id' => $sor, 'effective_from' => '2026-10-01', 'rate' => 120, 'source_col' => 2]]);
        DB::table('tender_items')->insert(['financial_year_id' => $fy, 'divi_code' => 'TG/1', 'particular' => 'Pit', 'unit' => 'nos', 'rate' => 15.5, 'range_id' => $r2->id]);
        DB::table('estimate_items')->insert(['financial_year_id' => $fy, 'divi_code' => 'ES/1', 'particular' => 'Fence', 'unit' => 'm', 'rate' => 40]);

        $get = fn (User $u, array $q) => $this->actingAs($u)->getJson(route('finance.item-rate', $q))->assertOk()->json();
        $a = $get($r1, ['code' => 'SN/1', 'date' => '2026-06-10']);
        $this->assertEquals([true, 'SOR', 100.0, 'Digging', 'cum'], [$a['found'], $a['source'], $a['rate'], $a['description'], $a['unit']]);
        $this->assertEquals(120.0, $get($r1, ['code' => 'SN/1', 'date' => '2026-10-01'])['rate']);   // on the effective date itself
        $this->assertEquals(120.0, $get($r1, ['code' => 'SN/1'])['rate']);                           // no date: the latest
        $early = $get($r1, ['code' => 'SN/1', 'date' => '2026-03-31']);
        $this->assertSame([true, null], [$early['found'], $early['rate']]);                        // nothing in force yet
        $this->assertStringContainsString('No SOR rate', $early['message']);

        $this->assertEquals([true, 'Estimate', 40.0], [($e = $get($r1, ['code' => 'ES/1']))['found'], $e['source'], $e['rate']]);
        $this->assertFalse($get($r1, ['code' => 'TG/1'])['found']);                              // a tender rate of another range is not visible
        $this->assertEquals(15.5, $get($r2, ['code' => 'TG/1'])['rate']);
        $this->assertEquals(15.5, $get($division, ['code' => 'TG/1'])['rate']);
        $this->assertFalse($get($r1, ['code' => 'unknown'])['found']);
        $this->assertFalse($get($r1, ['code' => ''])['found']);
    }
}
