<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A voucher-scanner login can only use the scan page (and log out / change nothing else). */
class ScannerOnly
{
    private const ALLOWED = ['scan.index', 'scan.lookup', 'scan.mark', 'logout', 'login', 'login.store'];

    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && $u->isScanner() && ! in_array($request->route()?->getName(), self::ALLOWED, true)) {
            return redirect()->route('scan.index');
        }

        return $next($request);
    }
}
