<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\DivisionSetting;
use App\Models\PartyRegistration;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Documents of one docket (office + month + docket number), for a range and for the Division's own entries:
 * Form No. 32 general vouchers, the Detail Abstract and the Bank Abstract. Only stored voucher values are printed.
 */
class DocketPrintController extends Controller
{
    private const DOCS = ['form32', 'detail', 'bank'];

    private const MONTHS = ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'];

    /** Entry type => prefix of the voucher number on the abstract (e.g. TE-43); the order here is the print order. */
    private const PREFIXES = ['Tender Entry' => 'TE', 'Free Entry' => 'FE', 'D.Wagers Salary' => 'DS', 'D.Wagers Arrears' => 'DA', 'Bene. Entry' => 'SB', 'WL Bene. Entry' => 'WL', 'B.T. Bill Entry' => 'BT'];

    public function index(Request $request): View
    {
        [$offices, $office] = $this->office($request);

        $order = array_flip(self::MONTHS);
        $batches = $this->query($office->id)->whereNotNull('entry_month')->whereNotNull('docket_no')
            ->selectRaw('entry_month, docket_no, COUNT(*) as vouchers, SUM(payable_total_amount) as gross, SUM(net_amount) as net')
            ->groupBy('entry_month', 'docket_no')->get()
            ->sort(fn ($a, $b) => [$order[$b->entry_month] ?? -1, (int) $b->docket_no] <=> [$order[$a->entry_month] ?? -1, (int) $a->docket_no])->values();

        return view('admin.finance.docket-print.index', ['offices' => $offices, 'office' => $office, 'batches' => $batches]);
    }

    public function print(Request $request, string $doc): View
    {
        abort_unless(in_array($doc, self::DOCS, true), 404);
        [, $office] = $this->office($request);
        $d = $request->validate(['month' => ['required', 'string', 'max:10'], 'docket_no' => ['required', 'integer', 'min:0']]);

        $vouchers = $this->sorted($this->query($office->id)->with('items')->where('entry_month', $d['month'])->where('docket_no', (int) $d['docket_no'])->get());

        return $this->render($doc, $vouchers, $office->id, ['month' => $d['month'], 'docketNo' => (int) $d['docket_no']]);
    }

    /** Form No. 32 of a single voucher, for whoever may see that voucher. */
    public function voucher(Request $request, Voucher $voucher): View
    {
        abort_unless(Voucher::query()->visibleTo($request->user())->whereKey($voucher->id)->exists(), 403);

        return $this->render('form32', collect([$voucher->load('items')]), $voucher->range_id, ['month' => $voucher->entry_month, 'docketNo' => $voucher->docket_no]);
    }

    /** @return array{0: Collection, 1: object} the offices the user may print for, and the chosen one */
    private function office(Request $request): array
    {
        $user = $request->user();
        abort_unless($user?->isRange() || $user?->isDivision(), 403);

        $offices = $user->isDivision() ? $user->units() : collect([(object) ['id' => $user->id, 'name' => $user->name]]);
        $office = $offices->firstWhere('id', (int) $request->query('office', $user->id));
        abort_unless($office, 403);

        return [$offices, $office];
    }

    private function query(int $officeId)
    {
        return Voucher::query()->forYear(CurrentFinancialYear::id())->where('range_id', $officeId);
    }

    private function sorted(Collection $vouchers): Collection
    {
        $order = array_flip(array_keys(self::PREFIXES));

        return $vouchers->sortBy(fn (Voucher $v) => [$order[$v->entry_type] ?? 99, (int) $v->serial_number])->values();
    }

    private function render(string $doc, Collection $vouchers, int $officeId, array $data): View
    {
        $office = User::findOrFail($officeId);
        $division = $office->isDivision() ? $office : ($office->division ?? $office);
        $setting = DivisionSetting::forUser($division);
        $profileName = $division->getOrCreateOfficeProfile()->display_name;
        // the first real office name on file (a login simply called "Division" is not one); the forms add "Division" themselves
        $divisionName = collect([$setting->division_name, $profileName])
            ->map(fn ($name) => trim(preg_replace('/\s*\bDivision$/i', '', trim((string) $name))))
            ->first(fn ($name) => $name !== '') ?? config('statutory.recon_division_name');

        $year = CurrentFinancialYear::model();
        $codes = \App\Models\BudgetCode::query()->whereIn('budget_code', $vouchers->pluck('budget_code')->filter()->unique())->get()->keyBy('budget_code');
        $parties = PartyRegistration::query()->where('range_id', $officeId)->whereIn('party_code', $vouchers->pluck('party_code')->filter()->unique())->get()->keyBy('party_code');

        return view('admin.finance.docket-print.'.$doc, $data + [
            'vouchers' => $vouchers,
            'officeName' => $office->isDivision() ? 'Division' : $office->name,
            'divisionName' => $divisionName,
            'yearCode' => $year->code,
            'prefixes' => self::PREFIXES,
            'heads' => $vouchers->mapWithKeys(fn (Voucher $v) => [$v->id => $this->serviceHead($v, $codes->get($v->budget_code))]),
            'parties' => $parties,
            'partyRows' => $doc === 'bank' ? $this->partyRows($vouchers) : collect(),
        ]);
    }

    /** The "સેવાનું સદર" line, from the budget code and the Form 53 scheme table; parts that are not on record are left out. */
    private function serviceHead(Voucher $v, ?\App\Models\BudgetCode $code): string
    {
        $demandKey = preg_match('#^\s*(\d{4}/\d+)#', (string) $code?->operating_head, $m) ? $m[1] : '';
        $demand = config('form53.demands')[$demandKey] ?? null;
        $scheme = config('form53.schemes')[(string) $v->scheme] ?? null;

        if (! $demand || ! $scheme) {
            return implode(', ', array_filter([
                $demand ? 'D.No.: '.$demand['demand_no'] : ($code?->demand_no ? 'D.No.: '.$code->demand_no : null),
                $demand ? 'M.H.: '.$demand['major_head'] : ($code?->major_head ? 'M.H.: '.$code->major_head : null),
                $v->scheme ? 'Scheme: '.$v->scheme : null,
            ]));
        }

        return 'D.No.: '.$demand['demand_no'].', M.H.: '.$demand['major_head'].', Sub M.H.: '.config('form53.sub_major_head')
            .', M.H.: '.preg_replace('/^Minor Head:\s*/', '', $scheme[0]).', Sub Head: '.$scheme[2];
    }

    /** One row per payee bank account, amounts added up. */
    private function partyRows(Collection $vouchers): Collection
    {
        $columns = ['payable_total_amount', 'deduction_sgst', 'deduction_cgst', 'deduction_igst', 'deduction_labour_cess', 'tds', 'gpf', 'cpf', 'p_tax', 'group_insurance', 'total_deduction', 'net_amount'];

        return $vouchers->groupBy(fn (Voucher $v) => mb_strtoupper(trim((string) $v->party_name)).'|'.trim((string) $v->account_no).'|'.trim((string) $v->ifsc))
            ->map(function (Collection $group) use ($columns) {
                $first = $group->first();
                $row = ['party_name' => $first->party_name, 'bank_name' => $first->bank_name, 'branch' => $first->branch, 'ifsc' => $first->ifsc, 'account_no' => $first->account_no];
                foreach ($columns as $c) {
                    $row[$c] = $group->sum(fn (Voucher $v) => (float) $v->{$c});
                }

                return $row;
            })->values();
    }

    public static function date(mixed $value): string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : '';
    }
}
