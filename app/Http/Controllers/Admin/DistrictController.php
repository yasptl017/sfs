<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Districts and their talukas (with DBT codes). A taluka picked on a beneficiary form fills in its district. */
class DistrictController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeUser($request);
        $districts = DB::table('districts')->orderBy('name')->get();
        $talukas = DB::table('talukas')->orderBy('name')->get()->groupBy('district_id');
        $used = fn (string $col, string $v) => DB::table('sf_beneficiaries')->where($col, $v)->exists() || DB::table('wl_beneficiaries')->where($col, $v)->exists() || DB::table('vouchers')->where($col, $v)->exists();

        return view('admin.districts.index', ['districts' => $districts, 'talukas' => $talukas, 'usedDistrict' => $districts->mapWithKeys(fn ($d) => [$d->id => $used('district', $d->name)]),
            'usedTaluka' => $talukas->flatten()->mapWithKeys(fn ($t) => [$t->id => $used('taluka', $t->name)])]);
    }

    public function storeDistrict(Request $request): RedirectResponse
    {
        $this->authorizeUser($request);
        $d = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('districts', 'name')], 'district_code' => ['nullable', 'string', 'max:20', Rule::unique('districts', 'district_code')]]);
        DB::table('districts')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', 'District added.');
    }

    public function updateDistrict(Request $request, int $id): RedirectResponse
    {
        $this->authorizeUser($request);
        $row = DB::table('districts')->where('id', $id)->first();
        abort_unless($row, 404);
        $d = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('districts', 'name')->ignore($id)], 'district_code' => ['nullable', 'string', 'max:20', Rule::unique('districts', 'district_code')->ignore($id)]]);
        if ($d['name'] !== $row->name && (DB::table('vouchers')->where('district', $row->name)->exists() || DB::table('sf_beneficiaries')->where('district', $row->name)->exists() || DB::table('wl_beneficiaries')->where('district', $row->name)->exists())) {
            return back()->withErrors(['name' => 'This district is used on vouchers or beneficiaries, so its name cannot be changed.']);
        }
        DB::table('districts')->where('id', $id)->update($d + ['updated_at' => now()]);

        return back()->with('status', 'District saved.');
    }

    public function destroyDistrict(Request $request, int $id): RedirectResponse
    {
        $this->authorizeUser($request);
        $row = DB::table('districts')->where('id', $id)->first();
        abort_unless($row, 404);
        if (DB::table('talukas')->where('district_id', $id)->exists()) {
            return back()->withErrors(['delete' => 'Delete its talukas first.']);
        }
        if (DB::table('vouchers')->where('district', $row->name)->exists() || DB::table('sf_beneficiaries')->where('district', $row->name)->exists() || DB::table('wl_beneficiaries')->where('district', $row->name)->exists()) {
            return back()->withErrors(['delete' => "{$row->name} is used on vouchers or beneficiaries and cannot be deleted."]);
        }
        DB::table('districts')->where('id', $id)->delete();

        return back()->with('status', 'District deleted.');
    }

    public function storeTaluka(Request $request): RedirectResponse
    {
        $this->authorizeUser($request);
        $d = $request->validate(['district_id' => ['required', Rule::exists('districts', 'id')], 'name' => ['required', 'string', 'max:255'], 'taluka_code' => ['nullable', 'string', 'max:20', Rule::unique('talukas', 'taluka_code')]]);
        if (DB::table('talukas')->where('district_id', $d['district_id'])->where('name', $d['name'])->exists()) {
            return back()->withErrors(['name' => 'This taluka already exists in the district.'])->withInput();
        }
        DB::table('talukas')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', 'Taluka added.');
    }

    public function updateTaluka(Request $request, int $id): RedirectResponse
    {
        $this->authorizeUser($request);
        $row = DB::table('talukas')->where('id', $id)->first();
        abort_unless($row, 404);
        $d = $request->validate(['name' => ['required', 'string', 'max:255'], 'taluka_code' => ['nullable', 'string', 'max:20', Rule::unique('talukas', 'taluka_code')->ignore($id)]]);
        if ($d['name'] !== $row->name && (DB::table('vouchers')->where('taluka', $row->name)->exists() || DB::table('sf_beneficiaries')->where('taluka', $row->name)->exists() || DB::table('wl_beneficiaries')->where('taluka', $row->name)->exists())) {
            return back()->withErrors(['name' => 'This taluka is used on vouchers or beneficiaries, so its name cannot be changed.']);
        }
        DB::table('talukas')->where('id', $id)->update($d + ['updated_at' => now()]);

        return back()->with('status', 'Taluka saved.');
    }

    public function destroyTaluka(Request $request, int $id): RedirectResponse
    {
        $this->authorizeUser($request);
        $row = DB::table('talukas')->where('id', $id)->first();
        abort_unless($row, 404);
        if (DB::table('vouchers')->where('taluka', $row->name)->exists() || DB::table('sf_beneficiaries')->where('taluka', $row->name)->exists() || DB::table('wl_beneficiaries')->where('taluka', $row->name)->exists()) {
            return back()->withErrors(['delete' => "{$row->name} is used on vouchers or beneficiaries and cannot be deleted."]);
        }
        DB::table('talukas')->where('id', $id)->delete();

        return back()->with('status', 'Taluka deleted.');
    }

    private function authorizeUser(Request $request): void
    {
        abort_unless($request->user()->isDivision() || $request->user()->isAdmin(), 403);
    }
}
