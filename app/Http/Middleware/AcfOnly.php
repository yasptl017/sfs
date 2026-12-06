<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An ACF login verifies vouchers of its ranges: the verification page and a read-only view of a voucher. */
class AcfOnly
{
    private const ALLOWED = ['acf.index', 'acf.approve', 'acf.reject', 'vouchers.show', 'vouchers.print', 'vouchers.index', 'logout', 'login', 'login.store'];

    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && $u->isAcf() && ! in_array($request->route()?->getName(), self::ALLOWED, true)) {
            return redirect()->route('acf.index');
        }

        return $next($request);
    }
}
