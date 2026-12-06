<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Yearly payment limit per party. The Division sets one default for all parties and can change the limit of an individual party.
 * Paid-to-date = payable total of the party's vouchers in the financial year (all units of the division), rejected vouchers left out.
 * A limit of 0 means "no limit".
 */
class PartyLimits
{
    public const NEAR = 0.9;   // "near the limit" from 90 %

    public static function divisionId(User $user): ?int
    {
        return $user->isDivision() ? $user->id : ($user->isRange() ? $user->division_id : null);
    }

    public static function defaultLimit(int $division, int $fy): float
    {
        return (float) DB::table('party_limit_settings')->where('financial_year_id', $fy)->where('division_id', $division)->value('default_limit');
    }

    /** The limit in force for one party: its own, else the default. Null when there is no limit. */
    public static function limitFor(int $division, int $fy, string $partyCode): ?float
    {
        $own = DB::table('party_limits')->where('financial_year_id', $fy)->where('division_id', $division)->where('party_code', $partyCode)->value('limit_amount');
        $limit = $own !== null ? (float) $own : self::defaultLimit($division, $fy);

        return $limit > 0 ? $limit : null;
    }

    /** Limit, paid so far and what is left for one party (null when no limit applies). */
    public static function remaining(User $user, int $fy, string $partyCode, ?int $exceptVoucher = null): ?array
    {
        $divisionId = self::divisionId($user);
        $limit = $divisionId ? self::limitFor($divisionId, $fy, $partyCode) : null;
        if ($limit === null) {
            return null;
        }
        $used = self::used($user->isDivision() ? $user : $user->division, $fy, $partyCode, $exceptVoucher);

        return ['limit' => $limit, 'used' => $used, 'remaining' => $limit - $used];
    }

    /** Payable total of the party's live vouchers in the year across the division's units, optionally leaving one voucher out. */
    public static function used(User $division, int $fy, string $partyCode, ?int $exceptVoucher = null): float
    {
        return (float) DB::table('vouchers')->where('financial_year_id', $fy)->whereIn('range_id', $division->unitIds())->where('party_code', $partyCode)
            ->whereNull('rejected_reason')->when($exceptVoucher, fn ($q) => $q->where('id', '!=', $exceptVoucher))->sum('payable_total_amount');
    }

    /**
     * Every party with vouchers this year, with its limit, used and balance.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(User $division, int $fy): Collection
    {
        $default = self::defaultLimit($division->id, $fy);
        $own = DB::table('party_limits')->where('financial_year_id', $fy)->where('division_id', $division->id)->get()->keyBy('party_code');
        $used = DB::table('vouchers')->where('financial_year_id', $fy)->whereIn('range_id', $division->unitIds())->whereNull('rejected_reason')
            ->groupBy('party_code')->selectRaw('party_code, MAX(party_name) as party_name, COUNT(*) as vouchers, SUM(payable_total_amount) as used')->get()->keyBy('party_code');

        return $used->keys()->merge($own->keys())->unique()->map(function ($code) use ($used, $own, $default) {
            $u = (float) ($used[$code]->used ?? 0);
            $o = $own[$code] ?? null;
            $limit = $o ? (float) $o->limit_amount : $default;
            $limit = $limit > 0 ? $limit : null;
            $pct = $limit ? $u / $limit : null;

            return [
                'party_code' => (string) $code, 'party_name' => $used[$code]->party_name ?? $o->party_name ?? '', 'vouchers' => (int) ($used[$code]->vouchers ?? 0),
                'used' => $u, 'limit' => $limit, 'own' => $o !== null, 'remark' => $o->remark ?? null,
                'balance' => $limit !== null ? $limit - $u : null, 'pct' => $pct,
                'status' => $limit === null ? 'No limit' : ($u > $limit + 0.005 ? 'Over limit' : ($pct >= self::NEAR ? 'Near limit' : 'Within limit')),
            ];
        })->sortByDesc(fn ($r) => $r['pct'] ?? -1)->values();
    }

    /** Parties over the limit (for the notice shown to the Division). */
    public static function overLimit(User $division, int $fy): Collection
    {
        return self::rows($division, $fy)->where('status', 'Over limit')->values();
    }
}
