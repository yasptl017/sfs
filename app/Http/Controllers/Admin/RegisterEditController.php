<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Add / edit / delete of the rows of the registers listed in config/register_forms.php. Every change is kept in register_changes. */
class RegisterEditController extends RegisterBrowseController
{
    public function create(Request $request, string $key): View
    {
        [$def, $form] = $this->load($request, $key);

        return $this->form($request, $key, $def, $form, null);
    }

    public function store(Request $request, string $key): RedirectResponse
    {
        [$def, $form] = $this->load($request, $key);
        $values = $this->validated($request, $key, $def, $form, null);
        $values += ['financial_year_id' => CurrentFinancialYear::id(), 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn($def['table'], 'serial_number') && ($values['serial_number'] ?? null) === null) {
            $values['serial_number'] = DB::table($def['table'])->where('financial_year_id', CurrentFinancialYear::id())->pluck('serial_number')->map(fn ($v) => (int) $v)->max() + 1;   // next number in the year
        }
        $id = DB::table($def['table'])->insertGetId($values);
        $this->log($request, $key, $id, 'created', null, $values);

        return redirect()->route('registers.index', $key)->with('status', 'Record added.');
    }

    public function edit(Request $request, string $key, int $id): View
    {
        [$def, $form] = $this->load($request, $key);

        return $this->form($request, $key, $def, $form, $this->row($request, $def, $form, $id));
    }

    public function update(Request $request, string $key, int $id): RedirectResponse
    {
        [$def, $form] = $this->load($request, $key);
        $row = $this->row($request, $def, $form, $id);
        $values = $this->validated($request, $key, $def, $form, $row);
        DB::transaction(function () use ($request, $key, $def, $row, $values) {
            DB::table($def['table'])->where('id', $row->id)->update($values + ['updated_at' => now()]);
            $old = array_intersect_key((array) $row, $values);
            $this->log($request, $key, $row->id, 'updated', $old, $values);
        });

        return redirect()->route('registers.index', $key)->with('status', 'Record updated.');
    }

    public function destroy(Request $request, string $key, int $id): RedirectResponse
    {
        [$def, $form] = $this->load($request, $key);
        $row = $this->row($request, $def, $form, $id);
        if ($why = $this->usedBy($form, $row)) {
            return back()->withErrors(['delete' => "This record cannot be deleted - it is used in $why."]);
        }
        DB::transaction(function () use ($request, $key, $def, $row) {
            if ($def['children'] ?? false) {
                DB::table($def['children']['table'])->where($def['children']['fk'], $row->id)->delete();
            }
            DB::table($def['table'])->where('id', $row->id)->delete();
            $this->log($request, $key, $row->id, 'deleted', (array) $row, null);
        });

        return redirect()->route('registers.index', $key)->with('status', 'Record deleted.');
    }

    /** SOR: add a dated rate to an item. */
    public function addRate(Request $request, string $key, int $id): RedirectResponse
    {
        [$def, $form] = $this->load($request, $key);
        abort_unless($form['rates'] ?? false, 404);
        $row = $this->row($request, $def, $form, $id);
        $d = $request->validate(['effective_from' => ['required', 'date'], 'rate' => ['required', 'numeric', 'min:0', 'max:99999999999']]);
        abort_if(DB::table('sor_rates')->where('sor_item_id', $row->id)->where('effective_from', $d['effective_from'])->exists(), 422, 'A rate with this effective date already exists - delete it first to change it.');
        $next = (int) DB::table('sor_rates')->where('sor_item_id', $row->id)->max('source_col') + 1;
        DB::table('sor_rates')->insert(['sor_item_id' => $row->id, 'effective_from' => $d['effective_from'], 'rate' => $d['rate'], 'source_col' => $next]);
        $this->log($request, $key, $row->id, 'updated', null, ['rate_added' => $d]);

        return back()->with('status', 'Rate added.');
    }

    /** SOR: delete a dated rate. */
    public function deleteRate(Request $request, string $key, int $id, int $rateId): RedirectResponse
    {
        [$def, $form] = $this->load($request, $key);
        abort_unless($form['rates'] ?? false, 404);
        $row = $this->row($request, $def, $form, $id);
        $rate = DB::table('sor_rates')->where('sor_item_id', $row->id)->where('id', $rateId)->first();
        abort_unless($rate, 404);
        abort_if($this->usedBy($form, $row), 422, 'This item is used in '.$this->usedBy($form, $row).', so its past rates cannot be deleted. Add a new dated rate instead.');
        DB::table('sor_rates')->where('id', $rate->id)->delete();
        $this->log($request, $key, $row->id, 'updated', ['rate_deleted' => (array) $rate], null);

        return back()->with('status', 'Rate deleted.');
    }

    // ------------------------------------------------------------------------------------------------ helpers
    /** @return array{0: array, 1: array} */
    private function load(Request $request, string $key): array
    {
        $def = $this->definition($request, $key);
        $form = config("register_forms.$key");
        abort_unless($form && isset($form['fields']), 404);
        abort_unless(in_array($request->user()->role, $form['roles'], true), 403);

        return [$def, $form];
    }

    /** The row, if the signed-in user may change it (a range login only its own office's rows). */
    private function row(Request $request, array $def, array $form, int $id): object
    {
        $q = $this->scopedBase($request, $def, $this->hasRange($def))->where('t.id', $id)->select('t.*');
        if ($form['office'] ?? false) {
            $q->when($request->user()->isRange(), fn ($w) => $w->where('t.range_id', $request->user()->id));
        }
        $row = $q->first();
        abort_unless($row, 404);

        return $row;
    }

    private function offices(Request $request): \Illuminate\Support\Collection
    {
        $u = $request->user();

        return match (true) {
            $u->isRange() => collect([(object) ['id' => $u->id, 'name' => $u->name]]),
            $u->isDivision() => $u->units(),
            default => User::where('role', 'range')->orderBy('name')->get(['id', 'name']),
        };
    }

    private function form(Request $request, string $key, array $def, array $form, ?object $row): View
    {
        $locked = $row && ($form['code'] ?? null) && $this->usedBy($form, $row) ? $form['code'] : null;

        return view('admin.registers.form', ['key' => $key, 'def' => $def, 'form' => $form, 'row' => $row, 'offices' => ($form['office'] ?? false) ? $this->offices($request) : collect(),
            'lockedCode' => $locked, 'usedBy' => $row ? $this->usedBy($form, $row) : null, 'rates' => ($form['rates'] ?? false) && $row ? DB::table('sor_rates')->where('sor_item_id', $row->id)->orderByDesc('effective_from')->get() : null]);
    }

    private function rules(array $field): array
    {
        [$col, , $type] = $field;
        $r = ($field[3] ?? false) ? ['required'] : ['nullable'];

        return array_merge($r, match ($type) {
            'int' => ['integer', 'min:0', 'max:2000000000'],
            'decimal' => ['numeric', 'min:0', 'max:999999999999'],
            'sdecimal' => ['numeric', 'min:-999999999999', 'max:999999999999'],   // may be negative (arrears differences)
            'date' => ['date'],
            'bool' => ['boolean'],
            'pan' => ['string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'ifsc' => ['string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'textarea' => ['string', 'max:5000'],
            default => ['string', 'max:500'],
        });
    }

    private function validated(Request $request, string $key, array $def, array $form, ?object $row): array
    {
        $rules = [];
        foreach ($form['fields'] as $f) {
            $rules[$f[0]] = $this->rules($f);
        }
        $office = $form['office'] ?? false;
        if ($office && $request->user()->isRange()) {
            $request->merge(['range_id' => $request->user()->id]);   // a range login only ever saves its own rows
        }
        if ($office === true) {
            $rules['range_id'] = ['required', Rule::in($this->offices($request)->pluck('id')->all())];
        } elseif ($office === 'optional') {
            $rules['range_id'] = ['nullable', Rule::in($this->offices($request)->pluck('id')->all())];
        }
        $d = $request->validate($rules, ['range_id.required' => 'Choose the office.', 'pan_card_no.regex' => 'PAN must look like ABCDE1234F.', 'ifsc.regex' => 'IFSC must look like SBIN0001234.']);
        $this->guardCode($form, $row, $d);
        $this->guardFrozen($form, $row, $d);

        $values = [];
        foreach ($form['fields'] as $f) {
            $v = $d[$f[0]] ?? null;
            $values[$f[0]] = $f[2] === 'bool' ? $request->boolean($f[0]) : (is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v);
            if ($f[2] === 'pan' || $f[2] === 'ifsc') {
                $values[$f[0]] = $values[$f[0]] !== null ? strtoupper($values[$f[0]]) : null;
            }
        }
        if ($office) {
            $values['range_id'] = $d['range_id'] ?? null;
            $values['range_name'] = $values['range_id'] ? ($this->offices($request)->firstWhere('id', (int) $values['range_id'])->name ?? null) : null;
        }
        foreach ($form['auto'] ?? [] as $col => [$a, $b]) {
            $values[$col] = isset($values[$a], $values[$b]) ? round((float) $values[$a] * (float) $values[$b], 2) : null;
        }
        // sums / differences of other columns, in order (a blank operand counts as 0; nothing is calculated when all are blank)
        foreach ($form['formula'] ?? [] as $col => $operands) {
            $op = array_shift($operands);
            $vals = array_map(fn ($c) => $values[$c] ?? null, $operands);
            if (count(array_filter($vals, fn ($v) => $v !== null)) === 0) {
                $values[$col] = null;
                continue;
            }
            $vals = array_map(fn ($v) => (float) $v, $vals);
            $values[$col] = round($op === '+' ? array_sum($vals) : array_shift($vals) - array_sum($vals), 2);
        }
        // unique within the year (and the office)
        foreach ($form['unique'] ?? [] as $col) {
            if ($values[$col] === null) {
                continue;
            }
            $dup = DB::table($def['table'])->where('financial_year_id', CurrentFinancialYear::id())->where($col, $values[$col])->when($office === true, fn ($q) => $q->where('range_id', $values['range_id']))->when($row, fn ($q) => $q->where('id', '!=', $row->id))->exists();
            if ($dup) {
                throw ValidationException::withMessages([$col => 'This '.strtolower($this->label($form, $col)).' already exists.']);
            }
        }

        return $values;
    }

    private function label(array $form, string $col): string
    {
        foreach ($form['fields'] as $f) {
            if ($f[0] === $col) {
                return $f[1];
            }
        }

        return $col;
    }

    /** A code that other records use cannot be changed. */
    private function guardCode(array $form, ?object $row, array $d): void
    {
        $code = $form['code'] ?? null;
        if ($row && $code && (string) ($d[$code] ?? '') !== (string) $row->{$code} && $this->usedBy($form, $row)) {
            throw ValidationException::withMessages([$code => 'The code cannot be changed - it is already used in '.$this->usedBy($form, $row).'.']);
        }
    }

    /** Once a record is used, the fields listed under 'frozen' (description, unit, rate) cannot change - a new dated rate is added instead. */
    private function guardFrozen(array $form, ?object $row, array $d): void
    {
        if (! $row || empty($form['frozen']) || ! $this->usedBy($form, $row)) {
            return;
        }
        foreach ($form['frozen'] as $col) {
            if (array_key_exists($col, $d) && trim((string) $d[$col]) !== trim((string) $row->{$col})) {
                throw ValidationException::withMessages([$col => $this->label($form, $col).' cannot be changed - it is already used in '.$this->usedBy($form, $row).'. Add a new dated rate instead.']);
            }
        }
    }

    /** "salary register" style description of where this row's code is used, or null. */
    private function usedBy(array $form, object $row): ?string
    {
        $code = $form['code'] ?? null;
        if (! $code || ($row->{$code} ?? '') === '') {
            return null;
        }
        $places = [];
        foreach ($form['used_by'] ?? [] as [$table, $col, $label]) {
            if (DB::table($table)->where($col, $row->{$code})->exists()) {
                $places[] = $label;
            }
        }

        return $places ? implode(' and ', $places) : null;
    }

    private function log(Request $request, string $key, ?int $id, string $action, ?array $old, ?array $new): void
    {
        $enc = fn ($a) => $a === null ? null : json_encode($a, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        DB::table('register_changes')->insert(['financial_year_id' => CurrentFinancialYear::id(), 'register_key' => $key, 'row_id' => $id, 'action' => $action,
            'old_values' => $enc($old), 'new_values' => $enc($new), 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
