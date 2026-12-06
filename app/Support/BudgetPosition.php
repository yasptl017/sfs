<?php

namespace App\Support;

use App\Models\AllotmentAdjustment;
use App\Models\AllotmentFromCircle;
use App\Models\AllotmentToRange;
use Illuminate\Support\Facades\DB;

/**
 * Allotment position of one budget code (in the signed-in financial year), using the rules proven against the sheets:
 *   circle     = LATEST cumulative restatement from Circle (by its own time stamp, not creation time)
 *   adjusted   = circle + adjustments received - adjustments given
 *   distributed= SUM of increments given to ranges
 *   pending    = adjusted - distributed
 */
class BudgetPosition
{
    public static function latestCircle(int $divisionId, int $budgetCodeId): ?AllotmentFromCircle
    {
        return AllotmentFromCircle::where('division_id', $divisionId)->where('budget_code_id', $budgetCodeId)
            ->orderByDesc('source_time_stamp')->orderByDesc('id')->first();
    }

    /** @return array{circle: float, in: float, out: float, adjusted: float, distributed: float, pending: float, circle_entry: ?AllotmentFromCircle} */
    public static function for(int $divisionId, int $budgetCodeId, ?int $excludeAdjustmentId = null, ?float $circleOverride = null): array
    {
        $circleEntry = self::latestCircle($divisionId, $budgetCodeId);
        $adj = AllotmentAdjustment::where('division_id', $divisionId)->when($excludeAdjustmentId, fn ($q) => $q->whereKeyNot($excludeAdjustmentId));
        $in = (float) (clone $adj)->where('to_budget_code_id', $budgetCodeId)->sum('amount');
        $out = (float) (clone $adj)->where('from_budget_code_id', $budgetCodeId)->sum('amount');
        $distributed = (float) AllotmentToRange::where('division_id', $divisionId)->where('budget_code_id', $budgetCodeId)->sum('amount');
        $net = (float) DB::table('allotment_net_adjustments')->where('financial_year_id', CurrentFinancialYear::id())->where('budget_code_id', $budgetCodeId)->sum('amount');   // 2025-26: only the net per code is known
        $in += max($net, 0);
        $out += max(-$net, 0);
        $circle = $circleOverride ?? (float) ($circleEntry?->amount ?? 0);   // override = "what if the current Circle figure were this" (guards)
        $adjusted = $circle + $in - $out;

        return ['circle' => $circle, 'in' => $in, 'out' => $out, 'adjusted' => $adjusted, 'distributed' => $distributed, 'pending' => $adjusted - $distributed, 'circle_entry' => $circleEntry];
    }

    /**
     * Circle figure of a code if the entry $excludeEntryId were removed and $adding (amount, time stamp, id) were saved - the newest
     * entry by time stamp wins, exactly as latestCircle() does. 0 when no entry would be left.
     */
    public static function circleAfter(int $divisionId, int $budgetCodeId, ?int $excludeEntryId, ?array $adding = null): float
    {
        $rows = AllotmentFromCircle::where('division_id', $divisionId)->where('budget_code_id', $budgetCodeId)
            ->when($excludeEntryId, fn ($q) => $q->whereKeyNot($excludeEntryId))->get(['id', 'amount', 'source_time_stamp'])
            ->map(fn ($e) => ['amount' => (float) $e->amount, 'ts' => (string) $e->source_time_stamp, 'id' => $e->id])->all();
        if ($adding) {
            $rows[] = $adding;
        }
        usort($rows, fn ($a, $b) => [$b['ts'], $b['id']] <=> [$a['ts'], $a['id']]);

        return (float) ($rows[0]['amount'] ?? 0);
    }

    /**
     * Division-wide proof: the sum of every code's adjusted allotment must equal the sum of the Circle allotments (transfers only move
     * money between codes). Returns the two sums and their difference.
     *
     * @return array{circle: float, adjusted: float, difference: float}
     */
    public static function divisionTotals(int $divisionId): array
    {
        $circle = $adjusted = 0.0;
        foreach (\App\Models\BudgetCode::pluck('id') as $id) {
            $p = self::for($divisionId, $id);
            $circle += $p['circle'];
            $adjusted += $p['adjusted'];
        }

        return ['circle' => round($circle, 2), 'adjusted' => round($adjusted, 2), 'difference' => round($adjusted - $circle, 2)];
    }
}
