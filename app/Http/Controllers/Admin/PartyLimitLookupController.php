<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CurrentFinancialYear;
use App\Support\PartyLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Voucher form: how much of the party's yearly limit is left (the voucher being edited is not counted against it). */
class PartyLimitLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $u = $request->user();
        abort_unless($u->isRange() || $u->isDivision(), 403);
        $code = trim((string) $request->query('code'));
        $r = $code === '' ? null : PartyLimits::remaining($u, CurrentFinancialYear::id(), $code, $request->integer('voucher') ?: null);

        return response()->json($r ? ['limited' => true] + array_map(fn ($x) => round($x, 2), $r) : ['limited' => false]);
    }
}
