<x-layouts.admin title="Initial Logins | Forest Inventory" heading="Initial Logins" subheading="Bootstrap the first division and range accounts from the initial logins file">
    <div class="space-y-5">

        {{-- Temporary administrator reminder --}}
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <h2 class="text-base font-semibold text-amber-900">Temporary administrator</h2>
            <p class="mt-1 text-sm text-amber-800">
                A built-in administrator login is available and works even on a fresh database. Username
                <span class="font-mono font-semibold">{{ config('admin.temp_admin.username') }}</span>.
                It is a bootstrap credential — change <span class="font-mono">TEMP_ADMIN_PASSWORD</span> in your
                <span class="font-mono">.env</span>, or set <span class="font-mono">TEMP_ADMIN_ENABLED=false</span>, once a
                permanent administrator exists.
            </p>
        </div>

        {{-- Import panel --}}
        <form class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('admin.initial-logins.import') }}">
            @csrf
            <h2 class="text-base font-semibold text-slate-950">Import initial logins</h2>
            <p class="mt-1 text-sm text-slate-500">
                Creates the division and range accounts listed below with their temporary passwords. Existing accounts keep
                their current password unless you tick <span class="font-medium">Reset passwords</span>.
            </p>

            @error('import') <p class="mt-3 form-error">{{ $message }}</p> @enderror

            @if(! $filePresent)
                <p class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    No initial logins file found at <span class="font-mono">{{ config('admin.initial_logins_path') }}</span>.
                </p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th>Office</th><th>Role</th><th>Username</th><th>Temporary password</th></tr></thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td>{{ $row['office'] }}</td>
                                    <td><span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">{{ $row['role'] }}</span></td>
                                    <td class="font-mono">{{ $row['username'] }}</td>
                                    <td class="font-mono">{{ $row['temporary_password'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-slate-500">The file is empty.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <label class="mt-4 flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="reset_passwords" value="1" class="rounded border-slate-300">
                    Reset passwords of existing accounts to the temporary ones above
                </label>

                <button class="primary-button mt-4" type="submit" onsubmit="return confirm('Import these logins?');">Import logins</button>
            @endif
        </form>

        {{-- Provisioned accounts --}}
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Provisioned logins</h2>
                <p class="text-sm text-slate-500">Division, range, ACF and scanner accounts. Reset a password or disable a login at any time.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Office</th><th>Username</th><th>Role</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                        @forelse($accounts as $account)
                            <tr>
                                <td>{{ $account->name }}</td>
                                <td class="font-mono">{{ $account->username }}</td>
                                <td><span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">{{ $account->role }}</span></td>
                                <td>
                                    @if($account->is_active)
                                        <span class="inline-block rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-block rounded bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Disabled</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <details>
                                            <summary class="secondary-button cursor-pointer list-none">Reset password</summary>
                                            <form class="mt-2 w-72 rounded-lg border border-emerald-100 bg-white p-3 shadow-lg" method="POST" action="{{ route('admin.initial-logins.update', $account) }}">
                                                @csrf @method('PUT')
                                                <label class="form-label">New password</label>
                                                <input class="form-input" type="password" name="password" required>
                                                <label class="form-label mt-2 block">Confirm password</label>
                                                <input class="form-input" type="password" name="password_confirmation" required>
                                                <button class="primary-button mt-3 w-full" type="submit">Save password</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.initial-logins.update', $account) }}" onsubmit="return confirm('{{ $account->is_active ? 'Disable' : 'Enable' }} this login?');">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="toggle_active" value="1">
                                            <button class="secondary-button {{ $account->is_active ? 'text-red-700' : 'text-emerald-700' }}" type="submit">{{ $account->is_active ? 'Disable' : 'Enable' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-500">No logins yet. Import the initial logins above to get started.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-layouts.admin>
