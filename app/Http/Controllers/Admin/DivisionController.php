<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeAdmin($request);
        $q = User::query()
            ->where('role', 'division')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();

                $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%"));
            })
            ->withCount('ranges')
            ->latest();
        \App\Support\ListTools::sort($q, $request, ['name' => 'name', 'username' => 'username', 'ranges' => 'ranges_count', 'created' => 'created_at']);
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            return \App\Support\ListTools::export($format, 'Divisions', [['Division', 'name'], ['Username', 'username'], ['Ranges', 'ranges_count', 'number'], ['Active', fn ($u) => $u->is_active ? 'Yes' : 'No'], ['Created', 'created_at', 'date']],
                $q->get(), \App\Support\ListTools::filterLines($request, ['search' => 'Search']));
        }

        return view('admin.divisions.index', ['divisions' => $q->paginate(\App\Support\ListTools::perPage($request, 50))->withQueryString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateDivision($request);

        User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['username'].'@sfs.local',
            'role' => 'division',
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Division login created successfully.');
    }

    public function update(Request $request, User $division): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless($division->isDivision(), 404);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users')->ignore($division)],
            'password' => ['nullable', 'string', 'min:4', 'confirmed'],
        ];
        $validated = $request->validate($rules);

        $attributes = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['username'].'@sfs.local',
        ];
        if (!empty($validated['password'])) {
            $attributes['password'] = Hash::make($validated['password']);
        }
        $division->update($attributes);

        return back()->with('status', 'Division updated successfully.');
    }

    public function destroy(Request $request, User $division): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless($division->isDivision(), 404);

        if ($division->ranges()->exists()) {
            return back()->withErrors(['division' => 'This division still has range accounts. Remove or reassign them before deleting it.']);
        }

        $division->delete();

        return back()->with('status', 'Division removed successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403);
    }

    /** @return array<string, mixed> */
    private function validateDivision(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users')],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ]);
    }
}
