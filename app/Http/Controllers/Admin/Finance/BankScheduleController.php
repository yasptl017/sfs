<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\OfficeOrderSetting;
use App\Models\OfficeProfile;
use App\Models\Voucher;
use App\Models\VoucherVersion;
use App\Support\AmountInWords;
use App\Support\CurrentFinancialYear;
use App\Support\ListTools;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bank schedules of an SNA / non-departmental advice: the payments are grouped by the party's bank into SBI, Gramin Bank,
 * D.D. (demand draft / party cheque) and NEFT (all other banks). Cheques are numbered per group; NEFT has no cheque.
 */
class BankScheduleController extends Controller
{
    public const GROUPS = ['SBI' => 'SBI', 'GRAMIN' => 'Gramin Bank', 'DD' => 'D.D.', 'NEFT' => 'NEFT (all other banks)'];

    /** Cheque-numbered groups. */
    private const CHEQUE_GROUPS = ['SBI', 'GRAMIN', 'DD'];

    public static function groupOf(?string $bank, ?string $account = null, ?string $ifsc = null): string
    {
        $b = mb_strtolower(trim((string) $bank));
        if (preg_match('/^(d\.?\s?d\.?|demand draft|party cheque)\b/u', $b) || ($b === '' && trim((string) $account) === '' && trim((string) $ifsc) === '')) {
            return 'DD';
        }
        if (str_contains($b, 'gramin')) {
            return 'GRAMIN';
        }
        if (preg_match('/state bank of india|^sbi\b/u', $b)) {
            return 'SBI';
        }

        return 'NEFT';
    }

    public function show(Request $request, int $adviceNo): View
    {
        [$vouchers] = $this->load($request, $adviceNo);
        $groups = $this->grouped($vouchers);

        return view('admin.finance.advices.bank-schedule', [
            'adviceNo' => $adviceNo, 'first' => $vouchers->first(), 'groups' => $groups, 'labels' => self::GROUPS, 'chequeGroups' => self::CHEQUE_GROUPS,
            'settings' => OfficeOrderSetting::forUser($request->user()->id),
        ]);
    }

    /** Numbers the not-yet-numbered vouchers of a group one after the other from the given cheque number. */
    public function assign(Request $request, int $adviceNo, string $group): RedirectResponse
    {
        abort_unless(in_array($group, self::CHEQUE_GROUPS, true), 404);
        $d = $request->validate(['start_no' => ['required', 'integer', 'min:1', 'max:99999999'], 'cheque_date' => ['nullable', 'date']], ['start_no.required' => 'Enter the first cheque number.']);
        [$vouchers] = $this->load($request, $adviceNo);

        $n = DB::transaction(function () use ($vouchers, $group, $d, $adviceNo) {
            $todo = $this->grouped($vouchers)[$group]->whereNull('cheque_no');
            abort_if($todo->isEmpty(), 422, 'Every payment of this group already has a cheque number.');
            $no = (int) $d['start_no'];
            foreach ($todo as $v) {
                VoucherVersion::create(['financial_year_id' => $v->financial_year_id, 'range_id' => $v->range_id, 'entry_type' => $v->entry_type, 'serial_number' => $v->serial_number, 'voucher_id' => $v->id,
                    'version_kind' => 'advice:cheque_no', 'source_file' => 'division processing', 'source_rows' => [], 'snapshot' => json_encode(['rows' => [['r' => null, 'c' => ['Cheque No.' => $v->cheque_no]]]]),
                    'differs_from_live' => true, 'diff_fields' => ['Cheque No.']]);
                $v->forceFill(['cheque_no' => (string) $no++, 'cheque_date' => $d['cheque_date'] ?? now()->toDateString()])->save();
            }

            return $todo->count();
        });

        return back()->with('status', "$n cheque number(s) assigned to ".self::GROUPS[$group].'.');
    }

    /** The schedule of one group: printable page (A4 landscape), Excel or CSV. */
    public function schedule(Request $request, int $adviceNo, string $group): View|Response
    {
        abort_unless(isset(self::GROUPS[$group]), 404);
        [$vouchers, $first] = $this->load($request, $adviceNo);
        $rows = $this->grouped($vouchers)[$group]->values();
        abort_if($rows->isEmpty(), 404);
        $settings = OfficeOrderSetting::forUser($request->user()->id);
        $title = 'Bank Schedule - '.self::GROUPS[$group];
        $total = round((float) $rows->sum('net_amount'), 2);

        if (($format = ListTools::exportFormat($request)) && $format !== 'pdf') {
            $columns = [['Sr.', fn ($r) => $r['sr'], 'number'], ['Range', 'range'], ['Party name', 'party_name'], ['PAN', 'pan_card_no'], ['Bank name', 'bank_name'], ['IFSC', 'ifsc'], ['Branch', 'branch'], ['Account no.', 'account_no'],
                ['Cheque no.', 'cheque_no'], ['Cheque date', 'cheque_date', 'date'], ['Net amount', 'net_amount', 'money']];
            $out = $rows->map(fn ($v, $i) => ['sr' => $i + 1, 'range' => $v->range?->name, 'party_name' => $v->party_name, 'pan_card_no' => $v->pan_card_no, 'bank_name' => $v->bank_name, 'ifsc' => $v->ifsc, 'branch' => $v->branch,
                'account_no' => (string) $v->account_no, 'cheque_no' => $v->cheque_no, 'cheque_date' => $v->cheque_date, 'net_amount' => (float) $v->net_amount])->all();
            $out[] = ['sr' => '', 'range' => '', 'party_name' => 'Total', 'pan_card_no' => '', 'bank_name' => '', 'ifsc' => '', 'branch' => '', 'account_no' => '', 'cheque_no' => '', 'cheque_date' => '', 'net_amount' => $total];

            return ListTools::export($format, $title, $columns, $out, ["Advice no. $adviceNo | Remitter account: {$settings->remitter_account_no} {$settings->remitter_bank_name}"],
                'BankSchedule_'.$group.'_Advice'.$adviceNo.'_'.CurrentFinancialYear::model()->code);
        }

        return view('admin.finance.advices.bank-schedule-print', [
            'adviceNo' => $adviceNo, 'first' => $first, 'group' => $group, 'title' => $title, 'rows' => $rows, 'total' => $total, 'words' => AmountInWords::rupees($total),
            'settings' => $settings, 'profile' => OfficeProfile::where('user_id', $request->user()->id)->first(), 'fy' => CurrentFinancialYear::model()->code,
        ]);
    }

    // ------------------------------------------------------------------------------------------------ helpers
    private function load(Request $request, int $adviceNo): array
    {
        abort_unless($request->user()?->isDivision(), 403);
        $vouchers = Voucher::query()->visibleTo($request->user())->forYear(CurrentFinancialYear::id())->where('advice_no', $adviceNo)->with('range:id,name')
            ->orderBy('range_id')->orderBy('entry_type')->orderBy('serial_number')->get();
        abort_if($vouchers->isEmpty(), 404);
        abort_unless($vouchers->every(fn ($v) => $v->payment_mode === 'SNA'), 404, 'Bank schedules are only for SNA / non-departmental advices.');

        return [$vouchers, $vouchers->first()];
    }

    /** @return array<string, \Illuminate\Support\Collection> a collection per group key (all four keys present) */
    private function grouped($vouchers): array
    {
        $by = $vouchers->groupBy(fn ($v) => self::groupOf($v->bank_name, $v->account_no, $v->ifsc));
        $out = [];
        foreach (array_keys(self::GROUPS) as $k) {
            $out[$k] = $by->get($k, collect());
        }

        return $out;
    }
}
