<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CurrentFinancialYear;
use App\Support\PartyLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Division screen: default yearly limit per party, parties over / near it, and a per-party change. */
class PartyLimitController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->division($request);
        $fy = CurrentFinancialYear::id();
        $rows = PartyLimits::rows($user, $fy);
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $shown = $rows->when($status, fn ($c) => $c->where('status', $status))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => stripos($r['party_name'].' '.$r['party_code'], $q) !== false))->values();

        return view('admin.party-limits.index', [
            'default' => PartyLimits::defaultLimit($user->id, $fy), 'rows' => $shown, 'all' => $rows, 'status' => $status, 'q' => $q,
            'fy' => CurrentFinancialYear::model()->code,
        ]);
    }

    public function saveDefault(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $data = $request->validate(['default_limit' => ['required', 'numeric', 'min:0', 'max:9999999999999']]);
        $fy = CurrentFinancialYear::id();
        $old = PartyLimits::defaultLimit($user->id, $fy);
        DB::table('party_limit_settings')->updateOrInsert(['financial_year_id' => $fy, 'division_id' => $user->id], ['default_limit' => $data['default_limit'], 'updated_at' => now(), 'created_at' => now()]);
        $this->log($request, $fy, 0, 'updated', ['default_limit' => $old], ['default_limit' => (float) $data['default_limit']]);

        return back()->with('status', 'Default yearly limit per party saved.');
    }

    public function saveParty(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $data = $request->validate(['party_code' => ['required', 'string', 'max:100'], 'party_name' => ['nullable', 'string', 'max:255'],
            'limit_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999'], 'remark' => ['nullable', 'string', 'max:500']]);
        $fy = CurrentFinancialYear::id();
        $where = ['financial_year_id' => $fy, 'division_id' => $user->id, 'party_code' => $data['party_code']];
        $old = DB::table('party_limits')->where($where)->first();
        DB::table('party_limits')->updateOrInsert($where, ['party_name' => $data['party_name'] ?? null, 'limit_amount' => $data['limit_amount'], 'remark' => $data['remark'] ?? null,
            'changed_by' => $user->id, 'updated_at' => now()] + ($old ? [] : ['created_at' => now()]));
        $id = DB::table('party_limits')->where($where)->value('id');
        $this->log($request, $fy, $id, $old ? 'updated' : 'created', $old ? ['limit_amount' => (float) $old->limit_amount, 'remark' => $old->remark] : null, ['party_code' => $data['party_code'], 'limit_amount' => (float) $data['limit_amount'], 'remark' => $data['remark'] ?? null]);

        return back()->with('status', 'Limit for '.(($data['party_name'] ?? null) ?: $data['party_code']).' saved.');
    }

    /** Remove an individual limit: the party goes back to the default. */
    public function resetParty(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $code = (string) $request->validate(['party_code' => ['required', 'string', 'max:100']])['party_code'];
        $fy = CurrentFinancialYear::id();
        $old = DB::table('party_limits')->where(['financial_year_id' => $fy, 'division_id' => $user->id, 'party_code' => $code])->first();
        if ($old) {
            DB::table('party_limits')->where('id', $old->id)->delete();
            $this->log($request, $fy, $old->id, 'deleted', ['party_code' => $code, 'limit_amount' => (float) $old->limit_amount], null);
        }

        return back()->with('status', 'Party limit reset to the default.');
    }

    private function division(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isDivision(), 403);

        return $user;
    }

    private function log(Request $request, int $fy, int $id, string $action, ?array $old, ?array $new): void
    {
        $enc = fn ($a) => $a === null ? null : json_encode($a, JSON_UNESCAPED_UNICODE);
        DB::table('register_changes')->insert(['financial_year_id' => $fy, 'register_key' => 'party-limit', 'row_id' => $id, 'action' => $action,
            'old_values' => $enc($old), 'new_values' => $enc($new), 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
