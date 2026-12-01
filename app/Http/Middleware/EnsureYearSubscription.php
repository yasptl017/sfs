<?php

namespace App\Http\Middleware;

use App\Support\CurrentFinancialYear;
use App\Support\YearSubscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks entering / changing data (any non-GET request) in a financial year whose subscription is not paid by the office once
 * the grace period (April) is over. Reading and printing stay possible; switching the year, logging out and changing the
 * password are always allowed.
 */
class EnsureYearSubscription
{
    private const ALWAYS_ALLOWED = ['logout', 'financial-year.switch', 'password.update', 'profile.password.update', 'role-switch.stop'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $request->isMethodSafe() || in_array($request->route()?->getName(), self::ALWAYS_ALLOWED, true)) {
            return $next($request);
        }
        $fy = CurrentFinancialYear::model();
        if (! YearSubscription::mayWrite($user, $fy)) {
            $msg = "The subscription of {$fy->code} has not been recorded for your office and the grace period ended on "
                .YearSubscription::graceUntil($fy)->format('d M Y').'. You can still view and print, but not enter or change data. Please contact the administrator.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 402);
            }

            return back()->withErrors(['subscription' => $msg])->setStatusCode(302)->with('status', $msg);
        }

        return $next($request);
    }
}
