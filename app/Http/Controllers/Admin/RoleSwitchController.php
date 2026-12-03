<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RoleSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Switch role": a division user works as one of its ranges; the administrator reads the log of switches and changes. */
class RoleSwitchController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isDivision(), 403);
        $d = $request->validate(['range_id' => ['required', 'integer']]);
        $range = User::find($d['range_id']);
        abort_unless($range, 404);
        RoleSwitch::start($request, $user, $range);

        return redirect()->route('dashboard')->with('status', "You are now working as {$range->name} range.");
    }

    public function stop(Request $request): RedirectResponse
    {
        abort_unless(RoleSwitch::active(), 403);
        RoleSwitch::stop($request, 'returned');

        return redirect()->route('dashboard')->with('status', 'You are back in the Division login.');
    }

    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeAdmin($request);
        $f = $request->validate(['division' => ['nullable', 'integer'], 'range' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $tz = 'Asia/Kolkata';
        $q = DB::table('role_switches as s')->join('users as d', 'd.id', '=', 's.user_id')->join('users as r', 'r.id', '=', 's.range_id')
            ->when($f['division'] ?? null, fn ($q, $v) => $q->where('s.user_id', $v))
            ->when($f['range'] ?? null, fn ($q, $v) => $q->where('s.range_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('s.started_at', '>=', \Illuminate\Support\Carbon::parse($v, $tz)->startOfDay()->utc()))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('s.started_at', '<=', \Illuminate\Support\Carbon::parse($v, $tz)->endOfDay()->utc()))
            ->select('s.*', 'd.name as division_name', 'r.name as range_name')
            ->selectSub(DB::table('role_switch_changes as c')->whereColumn('c.role_switch_id', 's.id')->where('c.kind', 'request')->selectRaw('count(*)'), 'requests')
            ->selectSub(DB::table('role_switch_changes as c')->whereColumn('c.role_switch_id', 's.id')->where('c.kind', '<>', 'request')->selectRaw('count(*)'), 'records')
            ->orderByDesc('s.started_at')->orderByDesc('s.id');
        \App\Support\ListTools::sort($q, $request, ['division' => 'd.name', 'range' => 'r.name', 'started' => 's.started_at', 'ended' => 's.ended_at', 'reason' => 's.end_reason',
            'requests' => DB::raw('requests'), 'records' => DB::raw('records')], null, 's.id');
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            $t = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone($tz)->format('d-m-Y H:i:s') : '';

            return \App\Support\ListTools::export($format, 'Role switch log', [
                ['#', 'id', 'number'], ['Division user', 'division_name'], ['Worked as range', 'range_name'], ['Started (IST)', fn ($s) => $t($s->started_at)], ['Ended (IST)', fn ($s) => $t($s->ended_at)],
                ['How it ended', fn ($s) => $s->ended_at ? ucfirst((string) $s->end_reason) : 'In progress'], ['Saves', 'requests', 'number'], ['Records changed', 'records', 'number'], ['IP', 'ip'],
            ], $q->get(), \App\Support\ListTools::filterLines($request, ['division' => 'Division user id', 'range' => 'Range id', 'from' => 'From', 'to' => 'To']));
        }

        return view('admin.role-switches.index', [
            'switches' => $q->paginate(\App\Support\ListTools::perPage($request, 50))->withQueryString(), 'filters' => $f, 'tz' => $tz,
            'divisions' => User::where('role', 'division')->orderBy('name')->get(['id', 'name']),
            'ranges' => User::where('role', 'range')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, int $switch): View
    {
        $this->authorizeAdmin($request);
        $s = DB::table('role_switches as s')->join('users as d', 'd.id', '=', 's.user_id')->join('users as r', 'r.id', '=', 's.range_id')
            ->where('s.id', $switch)->first(['s.*', 'd.name as division_name', 'r.name as range_name']);
        abort_unless($s, 404);

        return view('admin.role-switches.show', [
            's' => $s, 'tz' => 'Asia/Kolkata',
            'changes' => DB::table('role_switch_changes')->where('role_switch_id', $switch)->orderBy('happened_at')->orderBy('id')->get(),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
