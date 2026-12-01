<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * "Switch role": a division user works as one of the ranges of its division (the application then behaves exactly as for that
 * range). The switch and every change made during it are logged in role_switches / role_switch_changes (administrator only).
 */
class RoleSwitch
{
    public const KEY = 'role_switch';           // session: ['id' => role_switches.id, 'by' => division user id, 'range' => range user id]

    /** form fields never written to the log */
    private const SECRET = ['_token', '_method', 'password', 'password_confirmation', 'current_password'];

    /** columns never written to the log */
    private const SECRET_COLUMNS = ['password', 'remember_token'];

    /** Ranges the user may switch to: the active ranges of its own division. */
    public static function rangesFor(?User $user): \Illuminate\Support\Collection
    {
        if (! $user?->isDivision() || self::active()) {
            return collect();
        }

        return User::where('role', User::ROLE_RANGE)->where('division_id', $user->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    public static function start(Request $request, User $division, User $range): void
    {
        abort_unless($division->isDivision() && ! self::active(), 403, 'Only a division user can switch role.');
        abort_unless($range->isRange() && (int) $range->division_id === (int) $division->id && $range->is_active, 403, 'You can switch only to an active range of your division.');

        self::closeOpen($division->id, 'new switch');
        $id = DB::table('role_switches')->insertGetId([
            'user_id' => $division->id, 'range_id' => $range->id, 'started_at' => now(),
            'ip' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Auth::login($range);
        $request->session()->regenerate();
        $request->session()->put(self::KEY, ['id' => $id, 'by' => $division->id, 'range' => $range->id]);
    }

    /** Ends the switch; with $relogin the division user is signed in again (Return to Division), otherwise the caller logs out. */
    public static function stop(Request $request, string $reason, bool $relogin = true): void
    {
        $s = $request->session()->get(self::KEY);
        if (! $s) {
            return;
        }
        DB::table('role_switches')->where('id', $s['id'])->whereNull('ended_at')->update(['ended_at' => now(), 'end_reason' => $reason, 'updated_at' => now()]);
        $request->session()->forget(self::KEY);
        if ($relogin && ($division = User::find($s['by']))) {
            Auth::login($division);
            $request->session()->regenerate();
        }
    }

    /** Switches left open (browser closed, session expired) are closed at the time of their last logged change. */
    public static function closeOpen(int $divisionUserId, string $reason = 'session expired'): void
    {
        foreach (DB::table('role_switches')->where('user_id', $divisionUserId)->whereNull('ended_at')->get(['id', 'started_at']) as $open) {
            $last = DB::table('role_switch_changes')->where('role_switch_id', $open->id)->max('happened_at');
            DB::table('role_switches')->where('id', $open->id)->update(['ended_at' => $last ?? $open->started_at, 'end_reason' => $reason, 'updated_at' => now()]);
        }
    }

    /** The current switch (session), or null. */
    public static function active(): ?array
    {
        $s = app()->bound('session') && request()->hasSession() ? request()->session()->get(self::KEY) : null;

        return $s && (int) Auth::id() === (int) ($s['range'] ?? 0) ? $s : null;
    }

    public static function activeId(): ?int
    {
        return self::active()['id'] ?? null;
    }

    public static function switchedBy(): ?User
    {
        $s = self::active();

        return $s ? User::find($s['by']) : null;
    }

    /** One row per write request made while switched (what was submitted, on which screen, with what result). */
    public static function logRequest(Request $request, int $status): void
    {
        if (! ($id = self::activeId())) {
            return;
        }
        DB::table('role_switch_changes')->insert([
            'role_switch_id' => $id, 'happened_at' => now(), 'kind' => 'request', 'method' => $request->method(),
            'route_name' => $request->route()?->getName(), 'url' => $request->fullUrl(), 'status' => $status,
            'new_values' => json_encode(self::clean($request->except(self::SECRET)), JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** One row per record created / updated / deleted while switched, with the old and new values. */
    public static function logModel(string $kind, Model $model): void
    {
        if (! ($id = self::activeId())) {
            return;
        }
        if ($kind === 'updated') {
            $new = array_diff_key($model->getChanges(), array_flip(['updated_at']));
            if (! $new) {
                return;
            }
            $old = array_intersect_key($model->getRawOriginal(), $new);
        } else {
            $old = $kind === 'deleted' ? $model->getRawOriginal() : null;
            $new = $kind === 'created' ? $model->getAttributes() : null;
        }
        DB::table('role_switch_changes')->insert([
            'role_switch_id' => $id, 'happened_at' => now(), 'kind' => $kind,
            'method' => request()->method(), 'route_name' => request()->route()?->getName(),
            'table_name' => $model->getTable(), 'record_id' => is_numeric($model->getKey()) ? $model->getKey() : null,
            'old_values' => $old === null ? null : json_encode(self::clean(array_diff_key($old, array_flip(self::SECRET_COLUMNS))), JSON_UNESCAPED_UNICODE),
            'new_values' => $new === null ? null : json_encode(self::clean(array_diff_key($new, array_flip(self::SECRET_COLUMNS))), JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** files and objects are logged by name only */
    private static function clean(array $values): array
    {
        array_walk_recursive($values, function (&$v) {
            if ($v instanceof \Illuminate\Http\UploadedFile) {
                $v = '[file] '.$v->getClientOriginalName();
            } elseif ($v instanceof \DateTimeInterface) {
                $v = $v->format('Y-m-d H:i:s');
            } elseif (is_object($v)) {
                $v = method_exists($v, '__toString') ? (string) $v : '['.class_basename($v).']';
            }
        });

        return $values;
    }
}
