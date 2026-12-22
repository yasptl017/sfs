<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // built-in "break glass" administrator: works even on a fresh, unseeded database
        if ($admin = $this->attemptTempAdmin($credentials['username'], $credentials['password'])) {
            Auth::login($admin, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // deactivated accounts (e.g. old test logins) cannot sign in
        if (Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();
            if ($request->user()->isDivision()) {
                \App\Support\RoleSwitch::closeOpen($request->user()->id);   // a switch left open (browser closed) is closed now
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors(['username' => 'The provided username or password is incorrect.'])
            ->onlyInput('username');
    }

    /**
     * Match the hard-coded temporary administrator and return a provisioned admin user, or null.
     * The account row is created or refreshed on each successful match so the rest of the app
     * (which expects an authenticated User model) keeps working.
     */
    private function attemptTempAdmin(string $username, string $password): ?User
    {
        $cfg = config('admin.temp_admin');
        if (empty($cfg['enabled'])) {
            return null;
        }

        $userOk = hash_equals((string) $cfg['username'], $username);
        $passOk = hash_equals((string) $cfg['password'], $password);
        if (! $userOk || ! $passOk) {
            return null;
        }

        return User::updateOrCreate(
            ['username' => $cfg['username']],
            [
                'name' => $cfg['name'],
                'email' => $cfg['username'].'@sfs.local',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'password' => $password,
            ]
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        \App\Support\RoleSwitch::stop($request, 'logout', false);   // logging out while working as a range ends the switch
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
