<?php

namespace App\Support;

use App\Models\FinancialYear;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opens the next financial year (April - March) and, optionally, carries the standing registers of the latest year into it.
 * Nothing of the previous year is changed. Vouchers, allotments, L.C., cash account and other yearly transactions never carry over.
 */
class YearOpening
{
    /** register key => [label, table] that may be carried forward */
    public const REGISTERS = [
        'budget_codes' => ['Budget codes (no allotments)', 'budget_codes'],
        'places' => ['Plantation places / plots (round, beat, place, area)', 'range_locations'],
        'parties' => ['Party registration', 'party_registrations'],
        'tender_parties' => ['Tender parties', 'division_tender_parties'],
        'd_wagers' => ['D.Wager register', 'd_wagers'],
        'sf_beneficiaries' => ['SF beneficiaries', 'sf_beneficiaries'],
        'wl_beneficiaries' => ['WL beneficiaries', 'wl_beneficiaries'],
        'lookups' => ['Lists and office settings', 'lookups'],
    ];

    /** The year after the latest one, e.g. 2027-28 after 2026-27. */
    public static function nextCode(): string
    {
        $latest = FinancialYear::orderByDesc('code')->value('code');
        $start = $latest ? (int) substr($latest, 0, 4) + 1 : (int) now()->format('Y');

        return sprintf('%d-%02d', $start, ($start + 1) % 100);
    }

    /**
     * @param  array<int, string>  $carry  register keys to copy from the latest year
     * @return array{year: FinancialYear, copied: array<string, int>}
     */
    public static function open(User $admin, array $carry, bool $subscriptionRequired, ?float $fee, ?string $graceUntil): array
    {
        return DB::transaction(function () use ($admin, $carry, $subscriptionRequired, $fee, $graceUntil) {
            $from = FinancialYear::orderByDesc('code')->first();
            $code = self::nextCode();
            $start = (int) substr($code, 0, 4);
            $starts = Carbon::create($start, 4, 1);
            $year = FinancialYear::create([
                'code' => $code, 'starts_on' => $starts->toDateString(), 'ends_on' => Carbon::create($start + 1, 3, 31)->toDateString(), 'is_current' => false,
                'subscription_required' => $subscriptionRequired, 'subscription_fee' => $fee,
                'grace_until' => $graceUntil ?: $starts->copy()->addMonthNoOverflow()->subDay()->toDateString(),   // 30 April: one month of grace
                'opened_at' => now(), 'opened_by' => $admin->id,
            ]);
            $copied = [];
            if ($from) {
                foreach ($carry as $key) {
                    if (isset(self::REGISTERS[$key])) {
                        $copied[$key] = self::copyTable(self::REGISTERS[$key][1], $from->id, $year->id);
                    }
                }
            }

            return ['year' => $year, 'copied' => $copied];
        });
    }

    /** Copies every row of a year-scoped table into the new year (new ids, same contents, provenance columns kept). */
    private static function copyTable(string $table, int $fromFy, int $toFy): int
    {
        $cols = array_values(array_diff(Schema::getColumnListing($table), ['id', 'financial_year_id', 'created_at', 'updated_at']));
        $list = implode(', ', array_map(fn ($c) => "`$c`", $cols));
        $driverNow = DB::getDriverName() === 'sqlite' ? "datetime('now')" : 'NOW()';

        return DB::affectingStatement("INSERT INTO `$table` (`financial_year_id`, $list, `created_at`, `updated_at`) SELECT ?, $list, $driverNow, $driverNow FROM `$table` WHERE `financial_year_id` = ?", [$toFy, $fromFy]);
    }
}
