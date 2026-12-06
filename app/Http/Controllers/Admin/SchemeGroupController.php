<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Scheme merge groups used by Form 35 and the Cash Book: two or more schemes shown under one name.
 * Create, Extend (add schemes), Replace (set the whole list), Deactivate / Reactivate - every step is logged.
 */
class SchemeGroupController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->division($request);
        $fy = CurrentFinancialYear::id();
        $groups = DB::table('division_scheme_groups')->where('financial_year_id', $fy)->orderByDesc('is_active')->orderBy('name')->get()->map(function ($g) {
            $g->list = json_decode($g->schemes, true) ?: [];

            return $g;
        });
        $schemes = DB::table('vouchers')->where('financial_year_id', $fy)->whereIn('range_id', $user->unitIds())->whereNotNull('scheme')->where('scheme', '<>', '')->distinct()->orderBy('scheme')->pluck('scheme');

        return view('admin.scheme-groups.index', ['groups' => $groups, 'schemes' => $schemes]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->division($request);
        $d = $request->validate(['name' => ['required', 'string', 'max:255'], 'schemes' => ['required', 'array', 'min:2'], 'schemes.*' => ['string', 'max:500']],
            ['schemes.min' => 'Pick at least two schemes to merge.', 'schemes.required' => 'Pick at least two schemes to merge.']);
        $fy = CurrentFinancialYear::id();
        if (DB::table('division_scheme_groups')->where('financial_year_id', $fy)->where('name', $d['name'])->exists()) {
            return back()->withErrors(['name' => 'A group with this name already exists - extend or replace it instead.'])->withInput();
        }
        $this->clash($fy, $d['schemes'], null);
        $id = DB::table('division_scheme_groups')->insertGetId(['financial_year_id' => $fy, 'name' => $d['name'], 'schemes' => $this->enc($d['schemes']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->log($request, $fy, $id, 'created', null, ['name' => $d['name'], 'schemes' => array_values(array_unique($d['schemes']))]);

        return back()->with('status', "Group '{$d['name']}' created.");
    }

    public function update(Request $request, int $group): RedirectResponse
    {
        $this->division($request);
        $fy = CurrentFinancialYear::id();
        $row = DB::table('division_scheme_groups')->where('financial_year_id', $fy)->where('id', $group)->first();
        abort_unless($row, 404);
        $old = ['schemes' => json_decode($row->schemes, true) ?: [], 'is_active' => (bool) $row->is_active];
        $action = $request->validate(['action' => ['required', 'in:extend,replace,deactivate,activate']])['action'];

        if (in_array($action, ['extend', 'replace'], true)) {
            $d = $request->validate(['schemes' => ['required', 'array', 'min:1'], 'schemes.*' => ['string', 'max:500']], ['schemes.required' => 'Pick the schemes.']);
            $list = array_values(array_unique($action === 'extend' ? array_merge($old['schemes'], $d['schemes']) : $d['schemes']));
            if (count($list) < 2) {
                return back()->withErrors(['schemes' => 'A group needs at least two schemes.']);
            }
            $this->clash($fy, $list, $group);
            DB::table('division_scheme_groups')->where('id', $group)->update(['schemes' => $this->enc($list), 'updated_at' => now()]);
            $this->log($request, $fy, $group, $action === 'extend' ? 'extended' : 'replaced', $old, ['schemes' => $list]);

            return back()->with('status', "Group '{$row->name}' ".($action === 'extend' ? 'extended.' : 'replaced.'));
        }
        $on = $action === 'activate';
        if ($on) {
            $this->clash($fy, $old['schemes'], $group);
        }
        DB::table('division_scheme_groups')->where('id', $group)->update(['is_active' => $on, 'updated_at' => now()]);
        $this->log($request, $fy, $group, $on ? 'activated' : 'deactivated', $old, ['is_active' => $on]);

        return back()->with('status', "Group '{$row->name}' ".($on ? 'reactivated.' : 'deactivated - Form 35 and the Cash Book show its schemes separately again.'));
    }

    /** A scheme can sit in only one active group, or Form 35 would count it twice. */
    private function clash(int $fy, array $schemes, ?int $except): void
    {
        foreach (DB::table('division_scheme_groups')->where('financial_year_id', $fy)->where('is_active', true)->when($except, fn ($q) => $q->where('id', '!=', $except))->get() as $g) {
            $dup = array_intersect(json_decode($g->schemes, true) ?: [], $schemes);
            if ($dup) {
                throw \Illuminate\Validation\ValidationException::withMessages(['schemes' => 'Already in the active group "'.$g->name.'": '.implode(', ', $dup).'.']);
            }
        }
    }

    private function enc(array $schemes): string
    {
        return json_encode(array_values(array_unique($schemes)), JSON_UNESCAPED_UNICODE);
    }

    private function log(Request $request, int $fy, int $id, string $action, ?array $old, ?array $new): void
    {
        $enc = fn ($a) => $a === null ? null : json_encode($a, JSON_UNESCAPED_UNICODE);
        DB::table('register_changes')->insert(['financial_year_id' => $fy, 'register_key' => 'scheme-group', 'row_id' => $id, 'action' => substr($action, 0, 10), 'old_values' => $enc($old), 'new_values' => $enc($new),
            'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function division(Request $request): User
    {
        abort_unless($request->user()->isDivision(), 403);

        return $request->user();
    }
}
