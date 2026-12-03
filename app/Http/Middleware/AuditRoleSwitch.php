<?php

namespace App\Http\Middleware;

use App\Support\RoleSwitch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a division user works as a range ("Switch role"):
 *  - the range's password cannot be changed and no further switch can be started;
 *  - every write request (POST / PUT / PATCH / DELETE) is logged with the submitted form and the result status.
 * The old / new values of each changed record are logged by the model listener (AppServiceProvider).
 */
class AuditRoleSwitch
{
    private const BLOCKED_WHILE_SWITCHED = ['password.update', 'profile.password.update', 'role-switch.start'];

    private const NOT_LOGGED = ['role-switch.stop', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->hasSession() ? $request->session()->get(RoleSwitch::KEY) : null;
        if ($raw && ! RoleSwitch::active()) {
            $request->session()->forget(RoleSwitch::KEY);   // signed in as somebody else meanwhile: the stale marker is dropped
        }
        if (! RoleSwitch::active()) {
            return $next($request);
        }

        $route = $request->route()?->getName();
        if (in_array($route, self::BLOCKED_WHILE_SWITCHED, true)) {
            $msg = 'Not allowed while you are working as a range. Return to the Division first.';

            return $request->expectsJson() ? response()->json(['message' => $msg], 403) : back()->withErrors(['role_switch' => $msg])->with('status', $msg);
        }

        $response = $next($request);
        if (! $request->isMethodSafe() && ! in_array($route, self::NOT_LOGGED, true)) {
            RoleSwitch::logRequest($request, $response->getStatusCode());
        }

        return $response;
    }
}
