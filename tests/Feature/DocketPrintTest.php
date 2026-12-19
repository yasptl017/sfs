<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Form No. 32 voucher, Detail Abstract and Bank Abstract of a docket, for a range and for the Division's own entries. */
class DocketPrintTest extends TestCase
{
    use RefreshDatabase;

    private function voucher(User $office, int $serial, array $over = []): Voucher
    {
        $v = Voucher::create(array_merge([
            'financial_year_id' => CurrentFinancialYear::id(), 'range_id' => $office->id, 'entry_type' => 'Tender Entry', 'serial_number' => $serial,
            'party_name' => 'BRIGHT ENTERPRISE', 'account_no' => '111', 'ifsc' => 'SBIN0000001', 'entry_month' => 'Aug', 'docket_no' => 11, 'place' => 'Division Office',
            'payable_total_amount' => 1198125, 'deduction_sgst' => 11981, 'deduction_cgst' => 11981, 'tds' => 11981, 'total_deduction' => 35943, 'net_amount' => 1162182,
        ], $over));
        $v->items()->create(['line_no' => 1, 'description' => 'Vad', 'quantity' => 296, 'unit' => 'Plant', 'rate' => 675, 'amount' => 199800, 'raw_line' => '[]']);

        return $v;
    }

    private function url(string $doc, User $office): string
    {
        return route('finance.docket-print.print', ['doc' => $doc, 'office' => $office->id, 'month' => 'Aug', 'docket_no' => 11]);
    }

    public function test_division_prints_the_three_documents_of_its_docket(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        $this->voucher($division, 43);
        $this->voucher($division, 44);

        $this->actingAs($division)->get(route('finance.docket-print.index'))->assertOk()->assertSee('Bank Abstract');

        $this->actingAs($division)->get($this->url('form32', $division))->assertOk()
            ->assertSee('ફોર્મ નં. ૩૨ સામાન્ય વાઉચર')->assertSee('11,62,182')->assertSee('Rupees Eleven Lakh Sixty Two Thousand One Hundred Eighty Two Only')
            ->assertSee('SGST: 11981, CGST: 11981, TDS: 11981')->assertSee('aria-label="QR code', false);

        $this->actingAs($division)->get($this->url('detail', $division))->assertOk()
            ->assertSee('DIVISION રેંજ નાં Aug માસનાં ડોકેટ નંબર 11 ની વિગતો નીચે મુજબ છે.')->assertSee('TE-43')->assertSee('qua. 296, Per Plant@ 675 = 199800')->assertSee('₹23,96,250.00');

        // two vouchers of one bank account make one party row with the amounts added
        $this->actingAs($division)->get($this->url('bank', $division))->assertOk()
            ->assertSee('No. of Parties')->assertSee('₹23,96,250')->assertSee('₹23,24,364');
    }

    public function test_offices_are_limited_to_the_users_own(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        $range = User::factory()->create(['role' => 'range', 'division_id' => $division->id]);
        $other = User::factory()->create(['role' => 'range', 'division_id' => User::factory()->create(['role' => 'division'])->id]);
        $foreign = $this->voucher($other, 1, ['party_name' => 'Somebody Else']);
        $this->voucher($range, 2, ['party_name' => 'Range Party']);

        $this->actingAs($division)->get($this->url('bank', $range))->assertOk()->assertSee('Range Party')->assertDontSee('Somebody Else');
        $this->actingAs($division)->get($this->url('bank', $other))->assertForbidden();
        $this->actingAs($range)->get($this->url('bank', $division))->assertForbidden();
        $this->actingAs($range)->get(route('finance.docket-print.voucher', $foreign))->assertForbidden();
        $this->actingAs($other)->get(route('finance.docket-print.voucher', $foreign))->assertOk()->assertSee('Somebody Else');
    }

    public function test_the_service_head_line_comes_from_the_budget_code_and_scheme(): void
    {
        $division = User::factory()->create(['role' => 'division']);
        \App\Models\BudgetCode::create(['budget_code' => 'CAP96', 'operating_head' => '4406/96 Capital', 'scheme' => '06- FST- 8 Community Forestry Scheme (Trible)']);
        $v = $this->voucher($division, 1, ['budget_code' => 'CAP96', 'scheme' => '06- FST- 8 Community Forestry Scheme (Trible)']);

        $this->actingAs($division)->get(route('finance.docket-print.voucher', $v))->assertOk()
            ->assertSee('D.No.: 096 Capital, M.H.: 4406 Capital Outlay on Forestry and Wildlife, Sub M.H.: 01 Forestry, M.H.: 796 Trible Area Sub Plan, Sub Head: 06- Fst-08 Gujarat Community Forestry Project');
    }

    public function test_an_empty_docket_prints_a_notice(): void
    {
        $range = User::factory()->create(['role' => 'range']);
        foreach (['form32', 'detail', 'bank'] as $doc) {
            $this->actingAs($range)->get($this->url($doc, $range))->assertOk()->assertSee('nothing to print');
        }
    }
}
