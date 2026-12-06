<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_voucher_print_carries_both_the_barcode_and_the_qr_code(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $division->id]);
        $v = Voucher::create(['financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $range->id, 'range_name' => 'R', 'entry_type' => 'Free Entry', 'serial_number' => 1, 'budget_code' => 'A1',
            'party_name' => 'P', 'payable_total_amount' => 1, 'net_amount' => 1, 'unique_code' => '1070022/2']);
        $this->actingAs($range)->get(route('vouchers.print', $v))->assertOk()->assertSee('aria-label="Barcode 1070022/2"', false)->assertSee('aria-label="QR code 1070022/2"', false);
    }
}
