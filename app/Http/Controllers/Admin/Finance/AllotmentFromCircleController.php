<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AllotmentFromCircle;
use App\Models\BudgetCode;
use App\Support\BudgetPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Circle allotments are cumulative restatements: the newest entry of a budget code is its current allotment. */
class AllotmentFromCircleController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeDivision($request);
        $q = AllotmentFromCircle::query()->with('budgetCode')->where('division_id', $request->user()->id)->orderByDesc('source_time_stamp')->orderByDesc('id');
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->whereHas('budgetCode', fn ($b) => $b->where('budget_code', 'like', "%{$term}%")->orWhere('scheme', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")->orWhere('object_class', 'like', "%{$term}%"))
                ->orWhere('amount', 'like', "%{$term}%"));
        }
        $bc = fn (string $col) => fn ($q, $d) => $q->orderBy(\App\Models\BudgetCode::withoutGlobalScopes()->select($col)->whereColumn('budget_codes.id', 'allotments_from_circle.budget_code_id')->limit(1), $d);
        $sort = ['allotment_date' => 'allotment_date', 'rate' => 'rate', 'target' => 'target', 'allotment' => 'amount'];
        foreach (['budget_code', 'operating_head', 'scheme', 'object_class', 'object_code', 'description', 'item', 'model', 'scheme_year'] as $c) {
            $sort[$c] = $bc($c);
        }
        \App\Support\ListTools::sort($q, $request, $sort);
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            $cols = [];
            foreach (['budget_code' => 'Budget code', 'operating_head' => 'Operating head', 'scheme' => 'Scheme', 'object_class' => 'Object class', 'object_code' => 'Object code', 'description' => 'Description', 'item' => 'Item', 'model' => 'Model', 'scheme_year' => 'Scheme year'] as $c => $l) {
                $cols[] = [$l, fn ($e) => $e->budgetCode?->{$c}];
            }
            array_push($cols, ['Allotment date', 'allotment_date', 'date'], ['Rate', 'rate', 'money'], ['Target', 'target', 'number'], ['Allotment', 'amount', 'money'], ['Order no.', 'order_no'], ['Remarks', 'remarks']);

            return \App\Support\ListTools::export($format, 'Allotment from circle', $cols, $q->lazy(1000), \App\Support\ListTools::filterLines($request, ['q' => 'Search']));
        }

        return view('admin.finance.allotments-from-circle.index', ['entries' => $q->paginate(\App\Support\ListTools::perPage($request, 25))->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorizeDivision($request);

        return view('admin.finance.allotments-from-circle.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDivision($request);
        $data = $this->validatedData($request);
        $codeId = (int) BudgetCode::where('budget_code', $data['budget_code'])->value('id');
        $this->guardReduction($request, $codeId, null, ['amount' => (float) $data['allotment'], 'ts' => now()->format('Y-m-d H:i:s'), 'id' => PHP_INT_MAX]);

        AllotmentFromCircle::create([
            'division_id' => $request->user()->id,
            'budget_code_id' => BudgetCode::where('budget_code', $data['budget_code'])->value('id'),
            'ledger_sr' => ((int) AllotmentFromCircle::where('division_id', $request->user()->id)->max('ledger_sr')) + 1,
            'rate' => $data['rate'], 'target' => $data['target'], 'amount' => $data['allotment'], 'allotment_date' => $data['allotment_date'], 'order_no' => $data['order_no'] ?? null, 'remarks' => $data['remarks'] ?? null,
            'source_time_stamp' => now(), 'entered_by' => $request->user()->email, 'times_edited' => 0,
        ]);

        return redirect()->route('division.allotments-from-circle.index')
            ->with('status', 'Allotment from Circle entry created successfully. It is now the current (cumulative) allotment of this budget code.');
    }

    public function edit(Request $request, AllotmentFromCircle $allotmentFromCircle): View
    {
        $this->authorizeOwner($request, $allotmentFromCircle);

        return view('admin.finance.allotments-from-circle.form', array_merge($this->formData(), ['entry' => $allotmentFromCircle->load('budgetCode')]));
    }

    public function update(Request $request, AllotmentFromCircle $allotmentFromCircle): RedirectResponse
    {
        $this->authorizeOwner($request, $allotmentFromCircle);
        $data = $this->validatedData($request);
        $newCode = (int) BudgetCode::where('budget_code', $data['budget_code'])->value('id');
        $this->guardReduction($request, $newCode, $allotmentFromCircle->id, ['amount' => (float) $data['allotment'], 'ts' => (string) $allotmentFromCircle->source_time_stamp, 'id' => $allotmentFromCircle->id]);
        if ($newCode !== (int) $allotmentFromCircle->budget_code_id) {
            $this->guardReduction($request, (int) $allotmentFromCircle->budget_code_id, $allotmentFromCircle->id, null);   // the old code loses this entry
        }

        $allotmentFromCircle->update([
            'budget_code_id' => BudgetCode::where('budget_code', $data['budget_code'])->value('id'),
            'rate' => $data['rate'], 'target' => $data['target'], 'amount' => $data['allotment'], 'allotment_date' => $data['allotment_date'], 'order_no' => $data['order_no'] ?? null, 'remarks' => $data['remarks'] ?? null,
            'times_edited' => ((int) $allotmentFromCircle->times_edited) + 1,
        ]);

        return redirect()->route('division.allotments-from-circle.index')->with('status', 'Allotment from Circle entry updated successfully.');
    }

    public function destroy(Request $request, AllotmentFromCircle $allotmentFromCircle): RedirectResponse
    {
        $this->authorizeOwner($request, $allotmentFromCircle);
        $this->guardReduction($request, (int) $allotmentFromCircle->budget_code_id, $allotmentFromCircle->id, null);
        $allotmentFromCircle->delete();

        return back()->with('status', 'Allotment from Circle entry deleted successfully.');
    }

    /**
     * A Circle reduction (a lower restatement, an edit or a delete) may never push the code's adjusted allotment below what the
     * Division has already given to ranges: adjusted = new Circle figure + transfers in - transfers out, and it must stay >= distributed.
     */
    private function guardReduction(Request $request, int $codeId, ?int $excludeEntryId, ?array $adding): void
    {
        $div = $request->user()->id;
        $circle = BudgetPosition::circleAfter($div, $codeId, $excludeEntryId, $adding);
        $p = BudgetPosition::for($div, $codeId, null, $circle);
        if ($p['pending'] < -0.005) {
            throw \Illuminate\Validation\ValidationException::withMessages(['allotment' => sprintf(
                'Not allowed: the Circle allotment of %s would become %s, so the adjusted allotment (%s) would fall below the %s already given to ranges (short by %s). Take the allotment back from the ranges first.',
                BudgetCode::whereKey($codeId)->value('budget_code'), number_format($circle, 2), number_format($p['adjusted'], 2), number_format($p['distributed'], 2), number_format(-$p['pending'], 2)
            )]);
        }
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $budgetCodes = BudgetCode::query()->orderBy('budget_code')->get();

        return [
            'entry' => null,
            'budgetCodes' => $budgetCodes,
            'budgetCodeDetails' => $budgetCodes->mapWithKeys(fn (BudgetCode $code) => [$code->budget_code => $code->only(['operating_head', 'scheme', 'object_class', 'object_code', 'description', 'item', 'model', 'scheme_year'])]),
        ];
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'budget_code' => ['required', 'string', Rule::exists('budget_codes', 'budget_code')->where('financial_year_id', \App\Support\CurrentFinancialYear::id())],
            'allotment_date' => ['required', 'date'],
            'rate' => ['required', 'numeric', 'min:0'],
            'target' => ['required', 'numeric', 'min:0'],
            'allotment' => ['required', 'numeric', 'min:0'],
            'order_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function authorizeDivision(Request $request): void
    {
        abort_unless($request->user()->isDivision(), 403);
    }

    private function authorizeOwner(Request $request, AllotmentFromCircle $entry): void
    {
        $this->authorizeDivision($request);
        abort_unless($entry->division_id === $request->user()->id, 403);
    }
}
