<?php

namespace App\Support;

use App\Models\FinancialYear;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Who may work in a financial year that requires a subscription.
 *   - Years opened before this facility (subscription_required = false) are free for everyone.
 *   - The administrator is never restricted.
 *   - An office is covered when a payment of the year exists for: all offices, its division (covers the division office and
 *     every range of that division), or the office itself.
 *   - Grace period: until grace_until (default the end of April, the first month of the year) every office may work.
 *   - After the grace period an office that is not covered can still open and print its data, but cannot enter or change anything.
 */
class YearSubscription
{
    public const PAID = 'paid';

    public const FREE = 'not_required';

    public const GRACE = 'grace';

    public const BLOCKED = 'blocked';

    /** End of the grace period: the stored date, else the last day of the first month of the year (30 April). */
    public static function graceUntil(FinancialYear $fy): Carbon
    {
        return $fy->grace_until ? Carbon::parse($fy->grace_until)->endOfDay() : Carbon::parse($fy->starts_on)->addMonthNoOverflow()->subDay()->endOfDay();
    }

    public static function covered(User $user, FinancialYear $fy): bool
    {
        $division = $user->isDivision() ? $user->id : $user->division_id;

        return DB::table('subscriptions')->where('financial_year_id', $fy->id)->where(function ($q) use ($user, $division) {
            $q->where('scope', 'all')
                ->orWhere(fn ($w) => $w->where('scope', 'office')->where('office_id', $user->id))
                ->when($division, fn ($w) => $w->orWhere(fn ($x) => $x->where('scope', 'division')->where('office_id', $division)));
        })->exists();
    }

    public static function status(User $user, FinancialYear $fy): string
    {
        if (! $fy->subscription_required || $user->isAdmin()) {
            return self::FREE;
        }
        if (self::covered($user, $fy)) {
            return self::PAID;
        }

        return now()->lte(self::graceUntil($fy)) ? self::GRACE : self::BLOCKED;
    }

    public static function mayWrite(User $user, FinancialYear $fy): bool
    {
        return self::status($user, $fy) !== self::BLOCKED;
    }
}
