<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialYear;
use App\Models\User;
use App\Support\CurrentFinancialYear;
use App\Support\YearOpening;
use App\Support\YearSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Administrator: open the next financial year, record subscription fees, set the current year and the grace period. */
class YearOpeningController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);
        $years = FinancialYear::orderByDesc('code')->get();
        $year = FinancialYear::find($request->query('year')) ?? $years->first();
        $offices = User::query()->whereIn('role', ['division', 'range'])->where('is_active', true)->orderByRaw("role = 'range'")->orderBy('name')->get();
        $status = $year ? $offices->mapWithKeys(fn (User $u) => [$u->id => YearSubscription::status($u, $year)]) : collect();

        return view('admin.years.index', [
            'years' => $years, 'year' => $year, 'offices' => $offices, 'status' => $status,
            'payments' => $year ? DB::table('subscriptions as s')->leftJoin('users as u', 'u.id', '=', 's.office_id')->where('s.financial_year_id', $year->id)
                ->orderByDesc('s.paid_on')->orderByDesc('s.id')->get(['s.*', 'u.name as office_name', 'u.role as office_role']) : collect(),
            'divisions' => User::where('role', 'division')->orderBy('name')->get(['id', 'name']),
            'nextCode' => YearOpening::nextCode(), 'registers' => YearOpening::REGISTERS,
            'graceUntil' => $year ? YearSubscription::graceUntil($year) : null,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $d = $request->validate([
            'carry' => ['array'], 'carry.*' => [Rule::in(array_keys(YearOpening::REGISTERS))],
            'subscription_required' => ['nullable', 'boolean'], 'subscription_fee' => ['nullable', 'numeric', 'min:0'], 'grace_until' => ['nullable', 'date'],
        ]);
        $r = YearOpening::open($request->user(), $d['carry'] ?? [], (bool) ($d['subscription_required'] ?? false), isset($d['subscription_fee']) ? (float) $d['subscription_fee'] : null, $d['grace_until'] ?? null);
        $copied = collect($r['copied'])->map(fn ($n, $k) => YearOpening::REGISTERS[$k][0].': '.$n)->implode('; ');

        return redirect()->route('admin.years.index', ['year' => $r['year']->id])
            ->with('status', "Financial year {$r['year']->code} opened".($copied ? " (carried forward - $copied)" : '').'. It becomes the default year only when you make it current.');
    }

    public function update(Request $request, FinancialYear $year): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $d = $request->validate(['subscription_required' => ['nullable', 'boolean'], 'subscription_fee' => ['nullable', 'numeric', 'min:0'], 'grace_until' => ['nullable', 'date'], 'make_current' => ['nullable', 'boolean']]);
        DB::transaction(function () use ($year, $d) {
            $year->fill(['subscription_required' => (bool) ($d['subscription_required'] ?? false), 'subscription_fee' => $d['subscription_fee'] ?? null, 'grace_until' => $d['grace_until'] ?? null])->save();
            if (! empty($d['make_current'])) {
                FinancialYear::where('id', '!=', $year->id)->update(['is_current' => false]);
                $year->forceFill(['is_current' => true])->save();
            }
        });
        CurrentFinancialYear::forget();

        return back()->with('status', "Settings of {$year->code} saved.");
    }

    public function pay(Request $request, FinancialYear $year): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $d = $request->validate([
            'scope' => ['required', Rule::in(['all', 'division', 'office'])],
            'office_id' => ['nullable', 'required_unless:scope,all', 'integer', Rule::exists('users', 'id')->whereIn('role', ['division', 'range'])],
            'amount' => ['nullable', 'numeric', 'min:0'], 'paid_on' => ['required', 'date'], 'receipt_no' => ['nullable', 'string', 'max:100'], 'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($d['scope'] === 'division') {
            abort_unless(User::where('id', $d['office_id'])->where('role', 'division')->exists(), 422, 'Choose a division for a division-wide payment.');
        }
        DB::table('subscriptions')->insert([
            'financial_year_id' => $year->id, 'scope' => $d['scope'], 'office_id' => $d['scope'] === 'all' ? null : $d['office_id'], 'amount' => $d['amount'] ?? null,
            'paid_on' => $d['paid_on'], 'receipt_no' => $d['receipt_no'] ?? null, 'remarks' => $d['remarks'] ?? null, 'recorded_by' => $request->user()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Subscription payment recorded for '.$year->code.'.');
    }

    public function removePayment(Request $request, FinancialYear $year, int $payment): RedirectResponse
    {
        $this->authorizeAdmin($request);
        DB::table('subscriptions')->where('financial_year_id', $year->id)->where('id', $payment)->delete();

        return back()->with('status', 'Payment removed.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
