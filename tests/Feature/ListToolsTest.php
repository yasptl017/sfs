<?php

namespace Tests\Feature;

use App\Models\FinancialYear;
use App\Models\PartyRegistration;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** Sorting, rows per page, search over all records and CSV / Excel / PDF export on the list screens. */
class ListToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $division;

    private User $range;

    protected function setUp(): void
    {
        parent::setUp();
        $fy = FinancialYear::create(['code' => '2026-27', 'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31', 'is_current' => true]);
        $this->division = User::factory()->create(['role' => 'division', 'name' => 'Division']);
        $this->range = User::factory()->create(['role' => 'range', 'name' => 'Idar', 'division_id' => $this->division->id]);
        foreach ([['Bharat Traders', 300, 'Jun'], ['Amit Enterprise', 100, 'Apr'], ['ચંદ્રકાંત પટેલ', 200, 'May']] as $i => [$party, $amount, $month]) {
            Voucher::create(['financial_year_id' => $fy->id, 'range_id' => $this->range->id, 'entry_type' => 'Tender Entry', 'serial_number' => $i + 1, 'entry_month' => $month,
                'budget_code' => 'A3', 'party_name' => $party, 'payable_total_amount' => $amount, 'net_amount' => $amount]);
        }
    }

    private function partiesOnPage(string $url): array
    {
        preg_match_all('/<td class="max-w-\[16rem\] truncate" title="([^"]+)">\1</u', $this->actingAs($this->range)->get($url)->assertOk()->getContent(), $m);

        return $m[1];
    }

    public function test_vouchers_sort_by_any_column_both_ways_and_ignore_unknown_columns(): void
    {
        $this->assertSame(['Amit Enterprise', 'Bharat Traders', 'ચંદ્રકાંત પટેલ'], $this->partiesOnPage(route('vouchers.index', ['sort' => 'party'])));
        $this->assertSame(['Bharat Traders', 'ચંદ્રકાંત પટેલ', 'Amit Enterprise'], $this->partiesOnPage(route('vouchers.index', ['sort' => 'payable', 'dir' => 'desc'])));
        $this->assertSame(['Amit Enterprise', 'ચંદ્રકાંત પટેલ', 'Bharat Traders'], $this->partiesOnPage(route('vouchers.index', ['sort' => 'month'])), 'months in financial-year order');
        $this->actingAs($this->range)->get(route('vouchers.index', ['sort' => 'party_name; DROP TABLE users', 'dir' => 'sideways']))->assertOk();
        $this->actingAs($this->range)->get(route('vouchers.index', ['sort' => 'party']))->assertSee('▲')->assertSee('Showing')->assertSee('Export');
    }

    public function test_rows_per_page_and_page_links(): void
    {
        $this->actingAs($this->range)->get(route('vouchers.index', ['per_page' => 25]))->assertOk()->assertSee('<option value="25" selected', false);
        $this->actingAs($this->range)->get(route('vouchers.index', ['per_page' => 7]))->assertOk()->assertSee('<option value="50" selected', false);
    }

    public function test_csv_export_has_every_matching_row_in_the_chosen_order_with_gujarati(): void
    {
        $res = $this->actingAs($this->range)->get(route('vouchers.index', ['sort' => 'payable', 'dir' => 'desc', 'export' => 'csv']));
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = array_values(array_filter(explode("\n", trim(substr($csv, 3)))));
        $this->assertCount(4, $lines);
        $this->assertStringContainsString('Office,"Entry type"', $lines[0]);
        $this->assertStringContainsString('Bharat Traders', $lines[1]);
        $this->assertStringContainsString('ચંદ્રકાંત પટેલ', $lines[2]);
        $this->assertStringContainsString(',300,', $lines[1], 'money is exported as a plain number');
    }

    public function test_excel_export_is_a_real_xlsx_workbook(): void
    {
        $res = $this->actingAs($this->range)->get(route('vouchers.index', ['q' => 'Traders', 'export' => 'xlsx']));
        $res->assertOk();
        $this->assertStringContainsString('.xlsx', $res->headers->get('content-disposition'));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->getFile()->getPathname()));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
        $this->assertStringContainsString('Bharat Traders', $sheet);
        $this->assertStringNotContainsString('Amit Enterprise', $sheet, 'the search filter applies to the export');
        $this->assertStringContainsString('<v>300</v>', $sheet);
        $this->assertStringContainsString('Search: Traders', $sheet);
        $this->assertNotFalse(simplexml_load_string($sheet), 'well-formed XML');
        $zip->close();
    }

    public function test_pdf_export_is_a_print_page(): void
    {
        $this->actingAs($this->range)->get(route('vouchers.index', ['export' => 'pdf']))->assertOk()
            ->assertSee('Save as PDF')->assertSee('Vouchers 2026-27')->assertSee('ચંદ્રકાંત પટેલ')->assertSee('3 rows');
    }

    public function test_entry_lists_search_all_records_not_only_the_page_shown(): void
    {
        foreach (range(1, 30) as $n) {
            PartyRegistration::create(['range_id' => $this->range->id, 'serial_number' => $n, 'party_code' => "P$n", 'round' => 'R', 'party_name' => $n === 1 ? 'Oldest Supplier' : "Party $n", 'bank_name' => 'SBI', 'party_status' => 'Active']);
        }
        $page = $this->actingAs($this->range)->get(route('finance.registration.parties.index'))->assertOk();
        $page->assertDontSee('Oldest Supplier');   // newest first, 25 per page
        $this->actingAs($this->range)->get(route('finance.registration.parties.index', ['q' => 'oldest']))->assertOk()->assertSee('Oldest Supplier')->assertSee('of <strong>1</strong>', false);
        $this->actingAs($this->range)->get(route('finance.registration.parties.index', ['sort' => 'sr']))->assertOk()->assertSee('Oldest Supplier');
        $csv = $this->actingAs($this->range)->get(route('finance.registration.parties.index', ['export' => 'csv']))->assertOk()->streamedContent();
        $this->assertSame(31, count(array_filter(explode("\n", trim($csv)))), 'header + all 30 parties');
    }

    public function test_registers_sort_and_export(): void
    {
        $this->actingAs($this->division)->get(route('registers.index', ['key' => 'parties', 'sort' => 'party_name', 'dir' => 'desc']))->assertOk();
        $this->actingAs($this->division)->get(route('registers.index', ['key' => 'parties', 'export' => 'xlsx']))->assertOk();
        $this->actingAs($this->division)->get(route('registers.index', ['key' => 'parties', 'sort' => '1=1--']))->assertOk();
    }

    public function test_every_list_screen_renders_sorted_and_exports(): void
    {
        $range = ['finance.registration.parties.index', 'finance.registration.sf-beneficiaries.index', 'finance.registration.wl-beneficiaries.index', 'vouchers.index', 'reports.position'];
        $division = ['division.parties.index', 'division.cash-accounts.index', 'division.lc-entries.index', 'division.allotments-from-circle.index', 'division.allotment-adjustments.index',
            'division.advices.index', 'division.advices.pending', 'ranges.index', 'range-locations.index', 'reports.position'];
        $admin = ['admin.budget-codes.index', 'admin.divisions.index', 'admin.role-switches.index'];
        $sorts = ['sr', 'name', 'party', 'amount', 'date', 'range', 'code', 'budget_code', 'scheme', 'payable', 'started', 'from', 'remaining'];
        foreach ([[$this->range, $range], [$this->division, $division], [User::factory()->create(['role' => 'admin']), $admin]] as [$user, $routes]) {
            foreach ($routes as $name) {
                foreach ($sorts as $sort) {
                    $this->actingAs($user)->get(route($name, ['sort' => $sort, 'dir' => 'desc']))->assertOk();
                }
                foreach (['csv', 'xlsx', 'pdf'] as $fmt) {
                    $this->actingAs($user)->get(route($name, ['export' => $fmt]))->assertOk();
                }
            }
        }
    }
}
