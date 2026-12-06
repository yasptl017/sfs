<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherVersion;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** ACF verification of the vouchers of the ranges assigned to the ACF (sets approved_by_acf, or rejects with a reason). */
class AcfController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->acf($request);
        $status = $request->query('status', 'pending');
        $q = Voucher::query()->visibleTo($user)->forYear(CurrentFinancialYear::id())->with('range:id,name');
        match ($status) {
            'approved' => $q->whereNotNull('approved_by_acf')->whereNull('rejected_reason'),
            'rejected' => $q->whereNotNull('rejected_reason'),
            default => $q->whereNull('approved_by_acf')->whereNull('rejected_reason')->whereNull('advice_no'),
        };
        if ($term = trim((string) $request->query('q', ''))) {
            $q->where(fn ($w) => $w->where('party_name', 'like', "%$term%")->orWhere('unique_code', 'like', "%$term%")->orWhere('bill_no', 'like', "%$term%"));
        }
        if ($rid = $request->query('range_id')) {
            $q->where('range_id', (int) $rid);
        }

        return view('admin.acf.index', ['vouchers' => $q->orderBy('range_id')->orderBy('serial_number')->paginate(50)->withQueryString(), 'status' => $status, 'ranges' => $user->acfRanges()->get(['id', 'name']),
            'pending' => Voucher::query()->visibleTo($user)->forYear(CurrentFinancialYear::id())->whereNull('approved_by_acf')->whereNull('rejected_reason')->whereNull('advice_no')->count()]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $user = $this->acf($request);
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Tick at least one voucher.'])['ids'];
        $n = DB::transaction(function () use ($user, $ids) {
            $n = 0;
            foreach (Voucher::query()->visibleTo($user)->whereIn('id', $ids)->whereNull('approved_by_acf')->whereNull('rejected_reason')->whereNull('advice_no')->get() as $v) {
                $this->audit($v, 'acf:approved', $user->name);
                $v->forceFill(['approved_by_acf' => now()->format('Y-m-d H:i:s')])->save();
                $n++;
            }

            return $n;
        });

        return back()->with('status', "$n voucher(s) verified.");
    }

    public function reject(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = $this->acf($request);
        abort_unless(Voucher::query()->visibleTo($user)->whereKey($voucher->id)->exists(), 404);
        $d = $request->validate(['reason' => ['required', 'string', 'max:1000']], ['reason.required' => 'Enter the reason for rejecting the voucher.']);
        abort_if($voucher->advice_no !== null || $voucher->rejected_reason !== null, 422, 'This voucher is already rejected or has an advice.');
        $this->audit($voucher, 'acf:rejected', $d['reason']);
        $voucher->forceFill(['rejected_reason' => $d['reason'], 'rejection_date' => now()->toDateString(), 'approved_by_acf' => null])->save();

        return back()->with('status', 'Voucher rejected.');
    }

    private function audit(Voucher $v, string $kind, string $note): void
    {
        VoucherVersion::create(['financial_year_id' => $v->financial_year_id, 'range_id' => $v->range_id, 'entry_type' => $v->entry_type, 'serial_number' => $v->serial_number, 'voucher_id' => $v->id,
            'version_kind' => $kind, 'source_file' => 'ACF verification', 'source_rows' => [], 'snapshot' => json_encode(['rows' => [['r' => null, 'c' => ['Note' => $note]]]]), 'differs_from_live' => true, 'diff_fields' => ['ACF']]);
    }

    private function acf(Request $request)
    {
        abort_unless($request->user()->isAcf(), 403);

        return $request->user();
    }
}
