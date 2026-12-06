<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DivisionSetting;
use App\Models\OfficeOrderSetting;
use App\Models\OfficeProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Division settings (office details), range contact details with ACF assignment, and ACF logins. */
class DivisionSettingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->division($request);

        return view('admin.division-settings.index', [
            'setting' => DivisionSetting::forUser($user), 'types' => DivisionSetting::FORESTRY_TYPES,
            'ranges' => $user->ranges()->orderBy('name')->get(), 'acfs' => User::where('role', User::ROLE_ACF)->where('division_id', $user->id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $d = $request->validate([
            'division_name' => ['required', 'string', 'max:255'], 'short_code' => ['nullable', 'regex:/^[A-Za-z]{3}$/'], 'forestry_type' => ['nullable', Rule::in(DivisionSetting::FORESTRY_TYPES)],
            'cardex_no' => ['nullable', 'string', 'max:50'], 'circle_name' => ['nullable', 'string', 'max:255'], 'district_name' => ['nullable', 'string', 'max:255'],
            'treasury_code' => ['nullable', 'string', 'max:50'], 'ag_office_code' => ['nullable', 'string', 'max:50'], 'official_email' => ['nullable', 'email', 'max:255'],
            'phone_no' => ['nullable', 'string', 'max:30'], 'fax_no' => ['nullable', 'string', 'max:30'], 'remitter_account_no' => ['nullable', 'string', 'max:40'],
            'remitter_bank_name' => ['nullable', 'string', 'max:255'], 'remitter_branch_name' => ['nullable', 'string', 'max:255'], 'dcf_stamp_text' => ['nullable', 'string', 'max:500'],
            'accountant_name' => ['nullable', 'string', 'max:255'], 'accountant_mobile' => ['nullable', 'digits:10'],
            'reconciliation_address_en' => ['nullable', 'string', 'max:2000'], 'reconciliation_address_gu' => ['nullable', 'string', 'max:2000'],
        ], ['short_code.regex' => 'The short code is exactly 3 letters (e.g. SFS).', 'accountant_mobile.digits' => 'The accountant mobile must be 10 digits.']);
        $d['short_code'] = isset($d['short_code']) ? strtoupper($d['short_code']) : null;

        DB::transaction(function () use ($user, $d) {
            DivisionSetting::updateOrCreate(['user_id' => $user->id], $d);
            // the office-order and letterhead settings that carry the same details are kept in step
            OfficeOrderSetting::updateOrCreate(['user_id' => $user->id], ['remitter_account_no' => $d['remitter_account_no'] ?? null, 'remitter_bank_name' => $d['remitter_bank_name'] ?? null,
                'remitter_branch_name' => $d['remitter_branch_name'] ?? null, 'dcf_stamp_text' => $d['dcf_stamp_text'] ?? null, 'accountant_name' => $d['accountant_name'] ?? null,
                'accountant_mobile' => $d['accountant_mobile'] ?? null] + OfficeOrderSetting::DEFAULTS);
            $profile = $user->getOrCreateOfficeProfile();
            $profile->forceFill(array_filter(['district' => $d['district_name'] ?? null, 'email' => $d['official_email'] ?? null, 'phone' => $d['phone_no'] ?? null, 'fax' => $d['fax_no'] ?? null], fn ($v) => $v !== null))->save();
        });

        return back()->with('status', 'Division settings saved.');
    }

    public function updateRanges(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $request->validate(['ranges' => ['required', 'array'], 'ranges.*.rfo_email' => ['nullable', 'email', 'max:255'], 'ranges.*.rfo_mobile' => ['nullable', 'digits:10'],
            'ranges.*.acf_jurisdiction' => ['nullable', 'string', 'max:255'], 'ranges.*.acf_user_id' => ['nullable', 'integer']], ['ranges.*.rfo_mobile.digits' => 'A range mobile number must be 10 digits.']);
        $acfIds = User::where('role', User::ROLE_ACF)->where('division_id', $user->id)->pluck('id')->all();
        foreach ($user->ranges()->get() as $range) {
            $r = $request->input("ranges.{$range->id}");
            if ($r === null) {
                continue;
            }
            $acf = ($r['acf_user_id'] ?? null) ?: null;
            abort_if($acf !== null && ! in_array((int) $acf, $acfIds, true), 422, 'Unknown ACF login.');
            $range->forceFill(['rfo_email' => ($r['rfo_email'] ?? null) ?: null, 'rfo_mobile' => ($r['rfo_mobile'] ?? null) ?: null, 'acf_jurisdiction' => ($r['acf_jurisdiction'] ?? null) ?: null, 'acf_user_id' => $acf])->save();
        }

        return back()->with('status', 'Range details saved.');
    }

    public function storeAcf(Request $request): RedirectResponse
    {
        $user = $this->division($request);
        $d = $request->validate(['name' => ['required', 'string', 'max:255'], 'username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users')], 'password' => ['required', 'string', 'min:4', 'confirmed']]);
        User::create(['name' => $d['name'], 'username' => $d['username'], 'email' => $d['username'].'@sfs.local', 'role' => User::ROLE_ACF, 'division_id' => $user->id, 'password' => Hash::make($d['password'])]);

        return back()->with('status', 'ACF login created. Assign its ranges below.');
    }

    public function updateAcf(Request $request, User $acf): RedirectResponse
    {
        $user = $this->division($request);
        abort_unless($acf->role === User::ROLE_ACF && $acf->division_id === $user->id, 403);
        $d = $request->validate(['password' => ['nullable', 'string', 'min:4', 'confirmed']]);
        $acf->forceFill(empty($d['password']) ? ['is_active' => ! $acf->is_active] : ['password' => Hash::make($d['password'])])->save();

        return back()->with('status', empty($d['password']) ? ($acf->is_active ? 'Login enabled.' : 'Login disabled.') : 'Password changed.');
    }

    private function division(Request $request): User
    {
        abort_unless($request->user()->isDivision(), 403);

        return $request->user();
    }
}
