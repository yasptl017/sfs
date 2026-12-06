<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The Division creates logins for the clerks who only scan vouchers. */
class ScannerLoginController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isDivision(), 403);

        return view('admin.scan.logins', ['scanners' => User::where('role', User::ROLE_SCANNER)->where('division_id', $request->user()->id)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isDivision(), 403);
        $d = $request->validate(['name' => ['required', 'string', 'max:255'], 'username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users')], 'password' => ['required', 'string', 'min:4', 'confirmed']]);
        User::create(['name' => $d['name'], 'username' => $d['username'], 'email' => $d['username'].'@sfs.local', 'role' => User::ROLE_SCANNER, 'division_id' => $request->user()->id, 'password' => Hash::make($d['password'])]);

        return back()->with('status', 'Scanner login created.');
    }

    public function update(Request $request, User $scanner): RedirectResponse
    {
        abort_unless($request->user()->isDivision() && $scanner->role === User::ROLE_SCANNER && $scanner->division_id === $request->user()->id, 403);
        $d = $request->validate(['password' => ['nullable', 'string', 'min:4', 'confirmed']]);
        $scanner->forceFill(['is_active' => ! $request->has('password') ? ! $scanner->is_active : $scanner->is_active] + (! empty($d['password']) ? ['password' => Hash::make($d['password'])] : []))->save();

        return back()->with('status', ! empty($d['password']) ? 'Password changed.' : ($scanner->is_active ? 'Login enabled.' : 'Login disabled.'));
    }
}
