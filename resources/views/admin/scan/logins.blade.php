<x-layouts.admin title="Scanner logins | Forest Inventory" heading="Scanner logins" subheading="Clerks who only scan vouchers received at the Division">
    <div class="space-y-5">
        <form class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm" method="POST" action="{{ route('scanner-logins.store') }}">@csrf
            <h2 class="text-base font-semibold text-slate-950">Create scanner login</h2>
            <p class="mt-1 text-sm text-slate-500">A scanner login sees only the Scan voucher page.</p>
            <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div><label class="form-label" for="name">Name</label><input id="name" class="form-input" name="name" value="{{ old('name') }}">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="username">Username</label><input id="username" class="form-input" name="username" value="{{ old('username') }}">@error('username')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="password">Password</label><input id="password" class="form-input" type="password" name="password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="password_confirmation">Confirm password</label><input id="password_confirmation" class="form-input" type="password" name="password_confirmation"></div>
            </div>
            <div class="mt-4"><button class="primary-button" type="submit">Create login</button></div>
        </form>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="data-table"><thead><tr><th>Name</th><th>Username</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse($scanners as $s)
                    <tr><td>{{ $s->name }}</td><td>{{ $s->username }}</td><td>{{ $s->is_active ? 'Active' : 'Disabled' }}</td>
                        <td class="flex gap-2"><form method="POST" action="{{ route('scanner-logins.update', $s) }}">@csrf @method('PUT')<button class="secondary-button min-h-8 px-3 py-1 text-xs" type="submit">{{ $s->is_active ? 'Disable' : 'Enable' }}</button></form>
                            <form method="POST" action="{{ route('scanner-logins.update', $s) }}" class="flex gap-1">@csrf @method('PUT')<input class="form-input w-32 py-1 text-xs" type="password" name="password" placeholder="New password" required><input class="form-input w-32 py-1 text-xs" type="password" name="password_confirmation" placeholder="Repeat" required><button class="secondary-button min-h-8 px-3 py-1 text-xs" type="submit">Change password</button></form></td></tr>
                @empty<tr><td colspan="4" class="text-center">No scanner logins yet.</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</x-layouts.admin>
