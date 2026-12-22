<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\InitialLogins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin facility to bootstrap the first division and range logins from the
 * "initial logins" CSV (temporary passwords), and to reset / enable / disable
 * them afterwards. See config/admin.php for the file location.
 */
class InitialLoginController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.initial-logins.index', [
            'rows' => InitialLogins::rows(),
            'filePresent' => InitialLogins::path() !== null,
            'accounts' => User::query()
                ->whereIn('role', [User::ROLE_DIVISION, User::ROLE_RANGE, User::ROLE_ACF, User::ROLE_SCANNER])
                ->orderByRaw("FIELD(role, 'division', 'range', 'acf', 'scanner')")
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Create the accounts listed in the CSV. Existing accounts are kept; their
     * password is only overwritten when "Reset passwords" is ticked, so logins
     * edited later are not silently clobbered by a re-import.
     */
    public function import(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $rows = InitialLogins::rows();
        if ($rows === []) {
            return back()->withErrors(['import' => 'No initial logins file was found, or it is empty.']);
        }

        $resetPasswords = $request->boolean('reset_passwords');
        [$created, $updated, $skipped] = [0, 0, 0];

        DB::transaction(function () use ($rows, $resetPasswords, &$created, &$updated, &$skipped) {
            // provision the division(s) first so ranges can be linked to them
            $divisionIdByUsername = [];
            foreach (array_filter($rows, fn ($r) => $r['role'] === User::ROLE_DIVISION) as $row) {
                $result = $this->provision($row, null, $resetPasswords);
                $divisionIdByUsername[$row['username']] = $result['user']->id;
                $this->tally($result['state'], $created, $updated, $skipped);
            }

            // ranges (and any other role) link to the one division we just created, when there is one
            $defaultDivisionId = $divisionIdByUsername !== [] ? reset($divisionIdByUsername) : null;
            foreach (array_filter($rows, fn ($r) => $r['role'] !== User::ROLE_DIVISION) as $row) {
                $result = $this->provision($row, $defaultDivisionId, $resetPasswords);
                $this->tally($result['state'], $created, $updated, $skipped);
            }
        });

        return back()->with('status', "Initial logins imported — {$created} created, {$updated} updated, {$skipped} left unchanged.");
    }

    /**
     * Reset the password of, rename, or enable/disable a provisioned login.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:4', 'confirmed'],
        ]);

        $attributes = [];
        if ($request->has('toggle_active')) {
            $attributes['is_active'] = ! $user->is_active;
        }
        if (array_key_exists('name', $data)) {
            $attributes['name'] = $data['name'];
        }
        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $user->forceFill($attributes)->save();

        return back()->with('status', match (true) {
            ! empty($data['password']) => 'Password reset.',
            $request->has('toggle_active') => $user->is_active ? 'Login enabled.' : 'Login disabled.',
            default => 'Login updated.',
        });
    }

    /**
     * Create or refresh one login from a CSV row.
     *
     * @param  array{office: string, role: string, username: string, temporary_password: string}  $row
     * @return array{user: User, state: string}
     */
    private function provision(array $row, ?int $divisionId, bool $resetPasswords): array
    {
        $role = in_array($row['role'], [User::ROLE_DIVISION, User::ROLE_RANGE, User::ROLE_ACF, User::ROLE_SCANNER], true)
            ? $row['role']
            : User::ROLE_RANGE;

        $existing = User::where('username', $row['username'])->first();

        $attributes = [
            'name' => $row['office'] !== '' ? $row['office'] : $row['username'],
            'email' => $row['username'].'@sfs.local',
            'role' => $role,
            'division_id' => $role === User::ROLE_DIVISION ? null : $divisionId,
            'is_active' => true,
        ];

        if ($existing === null) {
            $attributes['username'] = $row['username'];
            $attributes['password'] = Hash::make($row['temporary_password'] !== '' ? $row['temporary_password'] : \Illuminate\Support\Str::random(12));

            return ['user' => User::create($attributes), 'state' => 'created'];
        }

        if ($resetPasswords && $row['temporary_password'] !== '') {
            $attributes['password'] = Hash::make($row['temporary_password']);
            $existing->forceFill($attributes)->save();

            return ['user' => $existing, 'state' => 'updated'];
        }

        // keep the existing (possibly already-changed) password; still correct the profile fields
        $existing->forceFill($attributes)->save();

        return ['user' => $existing, 'state' => $existing->wasChanged() ? 'updated' : 'skipped'];
    }

    private function tally(string $state, int &$created, int &$updated, int &$skipped): void
    {
        match ($state) {
            'created' => $created++,
            'updated' => $updated++,
            default => $skipped++,
        };
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403);
    }
}
