<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Looks up the rate of a work item for the voucher form: a SOR code gives the rate in force on the work-order date (latest dated rate on or before it);
 * tender / Bhav Patrak / estimate codes give their single rate. The form only suggests it - what the clerk types stays authoritative.
 */
class ItemRateController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $u = $request->user();
        abort_unless($u->isRange() || $u->isDivision(), 403);
        $code = trim((string) $request->query('code'));
        $date = $request->query('date');
        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
        if ($code === '') {
            return response()->json(['found' => false]);
        }
        // only the rates the office may see: for all ranges, or its own (the division sees its ranges too)
        $offices = $u->isDivision() ? $u->unitIds()->all() : [$u->id];
        $visible = fn ($q) => $q->where(fn ($w) => $w->whereNull('range_id')->orWhereIn('range_id', $offices));

        $sor = $visible(DB::table('sor_items')->where('divi_code', $code))->orderByDesc('financial_year_id')->first();
        if ($sor) {
            $rates = DB::table('sor_rates')->where('sor_item_id', $sor->id)->orderByDesc('effective_from');
            $rate = $date ? (clone $rates)->where('effective_from', '<=', $date)->first() : (clone $rates)->first();

            return response()->json(['found' => true, 'source' => 'SOR', 'description' => $sor->particular, 'unit' => $sor->unit, 'rate' => $rate ? (float) $rate->rate : null,
                'effective_from' => $rate?->effective_from, 'message' => $rate ? null : 'No SOR rate was in force on '.($date ?: 'that date').'.']);
        }
        foreach (['tender_items' => 'Tender', 'bhav_patrak_items' => 'Bhav Patrak', 'estimate_items' => 'Estimate'] as $table => $label) {
            $row = $visible(DB::table($table)->where('divi_code', $code))->orderByDesc('financial_year_id')->first();
            if ($row) {
                return response()->json(['found' => true, 'source' => $label, 'description' => $row->particular ?? ($row->place_item_name ?? null), 'unit' => $row->unit, 'rate' => $row->rate !== null ? (float) $row->rate : null, 'effective_from' => null, 'message' => null]);
            }
        }

        return response()->json(['found' => false]);
    }
}
