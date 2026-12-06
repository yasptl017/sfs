<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherVersion;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Quick-scan page: find a voucher by its unique code (typed or read by a barcode scanner) and mark it received at the Division. */
class VoucherScanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeScan($request);
        $code = trim((string) $request->query('code'));

        return view('admin.scan.index', ['code' => $code, 'voucher' => $code !== '' ? $this->find($request, $code) : null, 'looked' => $code !== '', 'recent' => $this->recent($request)]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $this->authorizeScan($request);
        $d = $request->validate(['code' => ['required', 'string', 'max:100']]);

        return redirect()->route('scan.index', ['code' => trim($d['code'])]);
    }

    public function mark(Request $request): RedirectResponse
    {
        $this->authorizeScan($request);
        $d = $request->validate(['code' => ['required', 'string', 'max:100']]);
        $v = $this->find($request, trim($d['code']));
        if (! $v) {
            return redirect()->route('scan.index')->withErrors(['code' => 'No voucher with this code in this division and year.']);
        }
        $back = redirect()->route('scan.index');
        if ($v->rejected_reason) {
            return $back->withErrors(['code' => 'This voucher is rejected and cannot be received.']);
        }
        if ($v->needs_recalculation) {
            return $back->withErrors(['code' => 'This voucher needs recalculation (party percentages changed). The range must re-save it first.']);
        }
        if ($v->received_at_division === 'Received') {
            return $back->with('status', 'Already marked as received.')->withInput(['code' => $v->unique_code]);
        }

        VoucherVersion::create(['financial_year_id' => $v->financial_year_id, 'range_id' => $v->range_id, 'entry_type' => $v->entry_type, 'serial_number' => $v->serial_number, 'voucher_id' => $v->id,
            'version_kind' => 'advice:received', 'source_file' => 'division scan', 'source_rows' => [], 'snapshot' => json_encode(['rows' => [['r' => null, 'c' => array_filter(['Received At Division' => $v->received_at_division])]]], JSON_UNESCAPED_UNICODE),
            'differs_from_live' => true, 'diff_fields' => ['Received At Division']]);
        $v->forceFill(['received_at_division' => 'Received'])->save();
        session()->push('scan.recent', $v->id);

        return redirect()->route('scan.index', ['code' => $v->unique_code])->with('status', 'Marked as received at the Division.');
    }

    private function authorizeScan(Request $request): void
    {
        abort_unless($request->user()->isDivision() || $request->user()->isScanner(), 403);
    }

    private function division(Request $request): User
    {
        $u = $request->user();

        return $u->isScanner() ? User::findOrFail($u->division_id) : $u;
    }

    private function find(Request $request, string $code): ?Voucher
    {
        return Voucher::query()->with('range:id,name')->forYear(CurrentFinancialYear::id())->whereIn('range_id', $this->division($request)->unitIds())->where('unique_code', $code)->first();
    }

    /** The vouchers scanned in this session, newest first. */
    private function recent(Request $request)
    {
        $ids = array_slice(array_reverse((array) session('scan.recent', [])), 0, 10);

        return $ids ? Voucher::with('range:id,name')->whereIn('id', $ids)->get()->sortBy(fn ($v) => array_search($v->id, $ids))->values() : collect();
    }
}
