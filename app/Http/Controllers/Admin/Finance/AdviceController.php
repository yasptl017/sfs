<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherVersion;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\FinalVoucherNumbering;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Division bill processing on the voucher columns (replaces the legacy JSON bill-advice modules).
 * An advice = all vouchers sharing one advice_no. IFMS advices (Simple Receipt / Contingency) are numbered 1.., SNA advices 5001..
 * Bill register no = "<advice no>/<financial year>". Final voucher nos: SR-n / CONT-n / SNA-n.
 */
class AdviceController extends Controller
{
    private array $deductionNote = [];

    public const BILL_TYPES = ['Simple Receipt', 'Contingency', 'SNA'];

    public const TREASURY_STATUSES = ['Approved', 'Query', 'Pending'];


    private const FIELDS = ['advice_no' => 'Advice No.', 'advice_date' => 'Advice Date', 'ifms_bill_type' => 'IFMS Bill Type', 'actual_ifms_bill_type' => 'Actual IFMS Bill Type',
        'bill_register_no' => 'Bill Register No.', 'bill_order_outward_no' => 'Bill Order Outward No.', 'gst_challan_no' => 'GST Challan No.', 'treasury_voucher_no' => 'Treasury Voucher No.',
        'treasury_approval_date' => 'Treasury Approval Date', 'treasury_approval_month' => 'Treasury Approval Month', 'treasury_status' => 'Treasury Status', 'epayment_code' => 'ePayment Code',
        'utr_no' => 'UTR No.', 'treasury_return_date' => 'Treasury Return Date', 'treasury_return_reason' => 'Reason of Return', 'received_at_division' => 'Received at Division', 'voucher_no_final' => 'Voucher No. Final', 'payment_mode' => 'Payment Mode'];

    /** Advices of the year with totals and status. */
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeDivision($request);
        $q = $this->base($request)->whereNotNull('advice_no')
            ->selectRaw('advice_no, MAX(ifms_bill_type) bill_type, MAX(advice_date) advice_date, MAX(bill_register_no) bill_register_no, COUNT(*) vouchers, SUM(payable_total_amount) payable, SUM(net_amount) net, '
                .'MAX(treasury_status) treasury_status, MAX(treasury_voucher_no) treasury_voucher_no, MAX(treasury_approval_date) treasury_date, MAX(gst_challan_no) gst_challan_no, SUM(voucher_no_final IS NOT NULL) finals, SUM(COALESCE(deduction_sgst,0)+COALESCE(deduction_cgst,0)+COALESCE(deduction_igst,0)) gst')
            ->groupBy('advice_no');
        if ($t = $request->query('bill_type')) {
            $q->where('ifms_bill_type', $t);
        }
        if ($s = $request->query('status')) {
            $s === 'pending' ? $q->havingRaw("(MAX(treasury_status) IS NULL OR MAX(treasury_status) = 'Pending')") : $q->havingRaw('MAX(treasury_status) = ?', [$s]);
        }
        // GST step of the process: only advices that deducted GST need a challan no.
        if ($g = $request->query('gst')) {
            $q->havingRaw('SUM(COALESCE(deduction_sgst,0)+COALESCE(deduction_cgst,0)+COALESCE(deduction_igst,0)) > 0');
            if ($g === 'pending') {
                $q->havingRaw('MAX(gst_challan_no) IS NULL');
            }
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('advice_no', (int) $term)->orWhere('bill_register_no', 'like', "%{$term}%")->orWhere('treasury_voucher_no', 'like', "%{$term}%")->orWhere('epayment_code', 'like', "%{$term}%"));
        }

        $q->orderByDesc('advice_no');
        \App\Support\ListTools::sort($q, $request, ['advice' => 'advice_no', 'bill_type' => \Illuminate\Support\Facades\DB::raw('bill_type'), 'date' => \Illuminate\Support\Facades\DB::raw('advice_date'),
            'register' => \Illuminate\Support\Facades\DB::raw('bill_register_no'), 'vouchers' => \Illuminate\Support\Facades\DB::raw('vouchers'), 'payable' => \Illuminate\Support\Facades\DB::raw('payable'),
            'net' => \Illuminate\Support\Facades\DB::raw('net'), 'treasury' => \Illuminate\Support\Facades\DB::raw('treasury_status')], null, 'advice_no');
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            return \App\Support\ListTools::export($format, 'Advices', [
                ['Advice no.', 'advice_no', 'number'], ['Bill type', 'bill_type'], ['Advice date', 'advice_date', 'date'], ['Bill register no.', 'bill_register_no'], ['Vouchers', 'vouchers', 'number'],
                ['Payable', 'payable', 'money'], ['Net', 'net', 'money'], ['Treasury status', 'treasury_status'], ['Treasury voucher no.', 'treasury_voucher_no'], ['Treasury date', 'treasury_date', 'date'],
                ['GST deducted', 'gst', 'money'], ['GST challan no.', 'gst_challan_no'], ['Final nos. given', 'finals', 'number'],
            ], $q->get(), \App\Support\ListTools::filterLines($request, ['q' => 'Search', 'bill_type' => 'Bill type', 'status' => 'Treasury status', 'gst' => 'GST']));
        }

        return view('admin.finance.advices.index', [
            'advices' => $q->paginate(\App\Support\ListTools::perPage($request, 50))->withQueryString(), 'filters' => $request->query(), 'billTypes' => self::BILL_TYPES,
            'pendingCount' => $this->pendingQuery($request)->count(),
        ]);
    }

    /** Vouchers received at the division and not yet in an advice. */
    public function pending(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeDivision($request);
        $receiveMode = $request->query('received') === '0';
        $q = ($receiveMode ? $this->notReceivedQuery($request) : $this->pendingQuery($request))->with('range:id,name');
        if ($r = $request->query('range_id')) {
            $q->where('range_id', $r);
        }
        if ($p = $request->query('payment_mode')) {
            $q->where('payment_mode', $p);
        }
        if ($t = $request->query('entry_type')) {
            $q->where('entry_type', $t);
        }

        $q->orderBy('range_id')->orderBy('entry_type')->orderBy('serial_number');
        \App\Support\ListTools::sort($q, $request, ['range' => fn ($q, $d) => $q->orderBy(User::select('name')->whereColumn('users.id', 'vouchers.range_id'), $d), 'type' => ['entry_type', 'serial_number'],
            'sr' => 'serial_number', 'bill_no' => 'bill_no', 'month' => 'entry_month', 'budget' => 'budget_code', 'party' => 'party_name', 'mode' => 'payment_mode', 'payable' => 'payable_total_amount', 'net' => 'net_amount']);
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            return \App\Support\ListTools::export($format, $receiveMode ? 'Vouchers not yet received' : 'Vouchers ready for an advice', [
                ['Range', fn ($v) => $v->range?->name], ['Entry type', 'entry_type'], ['Sr. no.', 'serial_number', 'number'], ['Bill no.', 'bill_no'], ['Month', 'entry_month'], ['Budget code', 'budget_code'],
                ['Party', 'party_name'], ['Payment mode', 'payment_mode'], ['Payable', 'payable_total_amount', 'money'], ['Net', 'net_amount', 'money'],
            ], $q->lazy(1000), \App\Support\ListTools::filterLines($request, ['range_id' => 'Range id', 'payment_mode' => 'Payment mode', 'entry_type' => 'Entry type']));
        }

        return view('admin.finance.advices.pending', [
            'vouchers' => $q->paginate(\App\Support\ListTools::perPage($request, 100))->withQueryString(), 'filters' => $request->query(), 'billTypes' => self::BILL_TYPES,
            'ranges' => User::whereIn('id', $this->base($request)->distinct()->pluck('range_id'))->orderBy('name')->get(['id', 'name']),
            'notReceived' => $this->notReceivedQuery($request)->count(), 'receiveMode' => $receiveMode, 'lcInHand' => ExpenditureReport::lcInHand(CurrentFinancialYear::id()),
        ]);
    }

    /** Marks vouchers as received at the division (a voucher must be received before it can go into an advice). */
    public function receive(Request $request): RedirectResponse
    {
        $this->authorizeDivision($request);
        $d = $request->validate(['voucher_ids' => ['required', 'array', 'min:1'], 'voucher_ids.*' => ['integer']], ['voucher_ids.required' => 'Select at least one voucher.']);
        $n = DB::transaction(function () use ($request, $d) {
            $vouchers = $this->notReceivedQuery($request)->whereIn('id', $d['voucher_ids'])->lockForUpdate()->get();
            foreach ($vouchers as $v) {
                $this->audit($v, 'received', ['received_at_division' => 'Received']);
            }

            return $vouchers->count();
        });

        $queue = ['received' => '0'] + $request->only(['range_id', 'payment_mode', 'entry_type']);

        return redirect()->route('division.advices.pending', $queue)->with('status', $n
            ? "$n voucher(s) marked as received. Open Ready to process to create an advice."
            : 'No vouchers changed. Check the receipt list and try again.');
    }

    /**
     * Creates advices from the selected vouchers: one advice per Scheme + Object Class (as the office has always done), numbered in turn.
     * Blocked when a group's total is more than the L.C. in hand of its scheme and class.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDivision($request);
        $d = $request->validate(['voucher_ids' => ['required', 'array', 'min:1'], 'voucher_ids.*' => ['integer'], 'bill_type' => ['required', Rule::in(self::BILL_TYPES)],
            'advice_date' => ['required', 'date'], 'bill_order_outward_no' => ['required', 'string', 'max:500']],
            ['voucher_ids.required' => 'Select at least one voucher.', 'bill_order_outward_no.required' => 'Enter the bill order outward no.']);

        $numbers = DB::transaction(function () use ($request, $d) {
            $fy = CurrentFinancialYear::id();
            DB::table('financial_years')->where('id', $fy)->lockForUpdate()->first();   // one advice-number allocation at a time
            $vouchers = $this->pendingQuery($request)->whereIn('id', $d['voucher_ids'])->lockForUpdate()->get();
            abort_if($vouchers->count() !== count(array_unique($d['voucher_ids'])), 422, 'Some selected vouchers are no longer pending.');
            abort_if($vouchers->contains('needs_recalculation', true), 422, 'Some selected vouchers need recalculation because the party\'s percentages changed. The range must re-save them first.');
            $sna = $d['bill_type'] === 'SNA';
            abort_if($vouchers->contains(fn ($v) => ($v->payment_mode === 'SNA') !== $sna), 422, 'SNA vouchers must go in an SNA advice and IFMS vouchers in a Simple Receipt / Contingency advice.');

            $groups = $vouchers->groupBy(fn ($v) => $v->scheme.'|'.$v->class)->sortKeys();
            $inHand = ExpenditureReport::lcInHand($fy);
            $short = [];
            foreach ($groups as $key => $g) {
                $total = round((float) $g->sum('payable_total_amount'), 2);
                if ($total > ($inHand[$key] ?? 0.0) + 0.004) {
                    [$scheme, $class] = explode('|', $key);
                    $short[] = "$scheme / $class: selected ".Format::inr($total).' is more than the L.C. in hand '.Format::inr($inHand[$key] ?? 0);
                }
            }
            abort_if($short, 422, 'Not enough L.C. in hand - '.implode('; ', $short));

            $fyCode = CurrentFinancialYear::model()->code;
            $next = $sna ? max(5000, (int) $this->allAdvices()->where('advice_no', '>=', 5001)->max('advice_no')) : (int) $this->allAdvices()->where('advice_no', '<', 5001)->max('advice_no');
            $made = [];
            foreach ($groups as $g) {
                $no = ++$next;
                foreach ($g as $v) {
                    // the voucher's own (actual) IFMS bill type is kept when it already has one
                    $this->audit($v, 'advice_created', ['advice_no' => $no, 'advice_date' => $d['advice_date'], 'ifms_bill_type' => $d['bill_type'], 'actual_ifms_bill_type' => $v->actual_ifms_bill_type ?: $d['bill_type'],
                        'bill_register_no' => "$no/$fyCode", 'bill_order_outward_no' => $d['bill_order_outward_no'], 'treasury_status' => 'Pending']);
                }
                $made[] = $no;
            }

            // which deduction reports will have something in them (the office downloads these right after making an advice)
            $this->deductionNote = collect(['GST' => ['deduction_sgst', 'deduction_cgst', 'deduction_igst'], 'TDS' => ['tds'], 'Labour cess' => ['deduction_labour_cess'], 'P.Tax' => ['p_tax']])
                ->filter(fn ($cols) => $vouchers->sum(fn ($v) => collect($cols)->sum(fn ($c) => (float) $v->{$c})) > 0)->keys()->all();

            return $made;
        });

        $msg = count($numbers) === 1 ? "Advice {$numbers[0]} created." : 'Advices '.implode(', ', $numbers).' created (one per scheme and object class).';

        if ($this->deductionNote) {
            $msg .= ' Deductions to report: '.implode(', ', $this->deductionNote).' - download them from Monthly reports.';
        }

        return count($numbers) === 1 ? redirect()->route('division.advices.show', $numbers[0])->with('status', $msg) : redirect()->route('division.advices.index')->with('status', $msg);
    }

    public function show(Request $request, int $adviceNo): View
    {
        $this->authorizeDivision($request);
        $vouchers = $this->base($request)->where('advice_no', $adviceNo)->with('range:id,name')->orderBy('range_id')->orderBy('entry_type')->orderBy('serial_number')->get();
        abort_if($vouchers->isEmpty(), 404);
        $first = $vouchers->first();

        return view('admin.finance.advices.show', ['adviceNo' => $adviceNo, 'vouchers' => $vouchers, 'first' => $first, 'billTypes' => self::BILL_TYPES,
            'edpTotals' => $vouchers->groupBy(fn ($v) => $v->edp_code ?: '-')->map(fn ($g) => ['count' => $g->count(), 'payable' => $g->sum('payable_total_amount'), 'net' => $g->sum('net_amount')])->sortKeys()]);
    }

    /**
     * Treasury result of a whole advice. Approved = voucher no. + date (+ ePayment code / UTR); Query = return date + reason;
     * Pending = back to "not yet decided" (all treasury fields cleared). The GST challan no. is never touched.
     */
    public function treasury(Request $request, int $adviceNo): RedirectResponse
    {
        $this->authorizeDivision($request);
        $status = $request->input('treasury_status');
        $d = $request->validate([
            'treasury_status' => ['required', Rule::in(self::TREASURY_STATUSES)],
            'treasury_voucher_no' => [Rule::requiredIf($status === 'Approved'), 'nullable', 'string', 'max:50'],
            'treasury_approval_date' => [Rule::requiredIf($status === 'Approved'), 'nullable', 'date'],
            'treasury_return_date' => [Rule::requiredIf($status === 'Query'), 'nullable', 'date'],
            'treasury_return_reason' => [Rule::requiredIf($status === 'Query'), 'nullable', 'string', 'max:1000'],
            'epayment_code' => ['nullable', 'string', 'max:100'], 'utr_no' => ['nullable', 'string', 'max:100'],
        ], ['treasury_voucher_no.required' => 'Enter the treasury voucher no. for an approved advice.', 'treasury_approval_date.required' => 'Enter the treasury approval date for an approved advice.',
            'treasury_return_date.required' => 'Enter the date the treasury returned the advice.', 'treasury_return_reason.required' => 'Enter the reason of return.']);

        $blank = ['treasury_voucher_no' => null, 'treasury_approval_date' => null, 'treasury_approval_month' => null, 'epayment_code' => null, 'utr_no' => null, 'treasury_return_date' => null, 'treasury_return_reason' => null];
        $values = match ($status) {
            'Approved' => array_merge($blank, array_intersect_key($d, $blank), ['treasury_status' => 'Approved', 'treasury_approval_month' => Carbon::parse($d['treasury_approval_date'])->format('M'),
                'treasury_return_date' => null, 'treasury_return_reason' => null]),
            'Query' => array_merge($blank, ['treasury_status' => 'Query', 'treasury_return_date' => $d['treasury_return_date'], 'treasury_return_reason' => $d['treasury_return_reason']]),
            default => array_merge($blank, ['treasury_status' => 'Pending']),
        };
        $this->apply($request, $adviceNo, 'treasury_details', $values);

        return back()->with('status', match ($status) {
            'Approved' => 'Treasury approval saved for the whole advice.', 'Query' => 'Advice marked as returned by the treasury (Query).', default => 'Advice set back to pending at the treasury.',
        });
    }

    public function gst(Request $request, int $adviceNo): RedirectResponse
    {
        $this->authorizeDivision($request);
        $d = $request->validate(['gst_challan_no' => ['nullable', 'string', 'max:100']]);
        $this->apply($request, $adviceNo, 'gst_challan', ['gst_challan_no' => $d['gst_challan_no'] ?: null]);

        return back()->with('status', 'GST challan number saved for the whole advice.');
    }

    public function numbers(Request $request, int $adviceNo): RedirectResponse
    {
        $this->authorizeDivision($request);
        $d = $request->validate(['advice_date' => ['required', 'date'], 'bill_register_no' => ['required', 'string', 'max:100'], 'bill_order_outward_no' => ['nullable', 'string', 'max:500']]);
        $this->apply($request, $adviceNo, 'numbers_changed', $d);

        return back()->with('status', 'Advice date / bill register no. / order no. updated.');
    }

    /**
     * Final voucher numbers (SR- / CONT- / SNA- series of the treasury-approval month) are given to ALL approved vouchers of the month and payment mode together,
     * never to one advice or one bill type alone - so the series stays in order. The advice only decides which month and mode.
     */
    public function finalNumbers(Request $request, int $adviceNo): RedirectResponse
    {
        $this->authorizeDivision($request);
        $vouchers = $this->base($request)->where('advice_no', $adviceNo)->get();
        abort_if($vouchers->isEmpty(), 404);
        abort_if($vouchers->contains(fn ($v) => $v->treasury_status !== 'Approved'), 422, 'Final voucher numbers are given after the treasury has approved the advice.');
        $first = $vouchers->first();
        $month = $first->treasury_approval_month ?: Carbon::parse($first->treasury_approval_date)->format('M');
        $mode = $first->payment_mode ?: ($first->ifms_bill_type === 'SNA' ? 'SNA' : 'IFMS');

        $result = DB::transaction(function () use ($request, $month, $mode) {
            DB::table('financial_years')->where('id', CurrentFinancialYear::id())->lockForUpdate()->first();   // one numbering run at a time

            return FinalVoucherNumbering::assignMonth($request->user(), CurrentFinancialYear::id(), $month, $mode);
        });
        $msg = $result['assigned'] > 0
            ? "Final voucher numbers given to {$result['assigned']} voucher(s) of $month ($mode) together - the whole month's batch, not only this advice."
            : "Nothing to number: every approved $mode voucher of $month already has a final number.";

        return back()->with('status', $msg);
    }

    /** Removes the advice from its vouchers (they become pending again). Not allowed once treasury has approved it. */
    public function destroy(Request $request, int $adviceNo): RedirectResponse
    {
        $this->authorizeDivision($request);
        $blocked = $this->base($request)->where('advice_no', $adviceNo)->where('treasury_status', 'Approved')->exists();
        abort_if($blocked, 422, 'This advice is already approved by the treasury and cannot be deleted.');
        $this->apply($request, $adviceNo, 'advice_deleted', array_fill_keys(array_keys(self::FIELDS), null), except: ['payment_mode', 'received_at_division']);

        return redirect()->route('division.advices.index')->with('status', "Advice $adviceNo deleted; its vouchers are pending again.");
    }

    // ------------------------------------------------------------------------------------------------ helpers
    private function authorizeDivision(Request $request): void
    {
        abort_unless($request->user()->isDivision(), 403);
    }

    private function base(Request $request)
    {
        return Voucher::query()->visibleTo($request->user())->forYear(CurrentFinancialYear::id());
    }

    private function notReceivedQuery(Request $request)
    {
        return $this->base($request)->whereNull('advice_no')->whereNull('rejected_reason')->where(fn ($q) => $q->whereNull('received_at_division')->orWhere('received_at_division', '!=', 'Received'));
    }

    private function allAdvices()
    {
        return Voucher::query()->forYear(CurrentFinancialYear::id());
    }

    private function pendingQuery(Request $request)
    {
        return $this->base($request)->whereNull('advice_no')->whereNull('rejected_reason')->where('received_at_division', 'Received');
    }

    private function apply(Request $request, int $adviceNo, string $kind, array $values, array $except = []): void
    {
        DB::transaction(function () use ($request, $adviceNo, $kind, $values, $except) {
            $vouchers = $this->base($request)->where('advice_no', $adviceNo)->lockForUpdate()->get();
            abort_if($vouchers->isEmpty(), 404);
            foreach ($vouchers as $v) {
                $this->audit($v, $kind, array_diff_key($values, array_flip($except)));
            }
        });
    }

    /** Update the given columns of a voucher and keep the old values as an audit version. */
    private function audit(Voucher $v, string $kind, array $values): void
    {
        $old = $new = [];
        foreach ($values as $col => $val) {
            $before = $v->{$col};
            $before = $before instanceof \DateTimeInterface ? $before->format('Y-m-d') : $before;
            if ((string) $before !== (string) ($val ?? '')) {
                $old[self::FIELDS[$col] ?? $col] = $before;
                $new[$col] = $val;
            }
        }
        if (! $new) {
            return;
        }
        VoucherVersion::create(['financial_year_id' => $v->financial_year_id, 'range_id' => $v->range_id, 'entry_type' => $v->entry_type, 'serial_number' => $v->serial_number, 'voucher_id' => $v->id,
            'version_kind' => 'advice:'.$kind, 'source_file' => 'division processing', 'source_rows' => [], 'snapshot' => json_encode(['rows' => [['r' => null, 'c' => array_filter($old, fn ($x) => $x !== null)]]], JSON_UNESCAPED_UNICODE),
            'differs_from_live' => true, 'diff_fields' => array_keys($old)]);
        $v->forceFill($new)->save();
    }
}
