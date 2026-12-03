<x-layouts.admin title="Budget Codes | Forest Inventory" heading="Budget Code Management" subheading="All configured budget codes">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" class="flex w-full gap-2 sm:max-w-md"><input class="form-input min-h-9 py-1.5" type="search" name="q" value="{{ request('q') }}" placeholder="Search budget code, scheme, description, model... (Enter)" data-budget-code-search>@foreach(request()->only(['sort', 'dir', 'per_page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach<button class="secondary-button min-h-9 px-3" type="submit">Search</button>@if(request('q'))<a class="secondary-button min-h-9 px-3" href="{{ url()->current() }}">Clear</a>@endif</form>
            <a class="primary-button whitespace-nowrap sm:ml-auto" href="{{ route('admin.budget-codes.create') }}">Add Budget Code</a>
        </div>
        <x-list-bar :paginator="$budgetCodes" />
        <div class="overflow-x-auto rounded-lg border border-emerald-100 bg-white">
            <table class="data-table compact-data-table min-w-[100rem]">
                <thead>
                    <tr>
                        @foreach(['budget_code' => 'Budget Code','operating_head' => 'Operating Head','scheme' => 'Scheme','object_class' => 'Object Class','object_code' => 'Object Code','description' => 'Description','item' => 'Item','model' => 'Model','scheme_year' => 'Scheme Year'] as $k => $label)
                            <x-sort-th :key="$k" :label="e($label)" />
                        @endforeach
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($budgetCodes as $budgetCode)
                        <tr data-budget-code-row>
                            <td>{{ $budgetCode->budget_code }}</td>
                            <td>{{ $budgetCode->operating_head ?? '-' }}</td>
                            <td>{{ $budgetCode->scheme ?? '-' }}</td>
                            <td>{{ $budgetCode->object_class ?? '-' }}</td>
                            <td>{{ $budgetCode->object_code ?? '-' }}</td>
                            <td>{{ $budgetCode->description ?? '-' }}</td>
                            <td>{{ $budgetCode->item ?? '-' }}</td>
                            <td>{{ $budgetCode->model ?? '-' }}</td>
                            <td>{{ $budgetCode->scheme_year ?? '-' }}</td>
                            <td>
                                <div class="flex flex-nowrap gap-1">
                                    <a class="secondary-button min-h-7 px-1.5 py-0.5 text-[10px]" href="{{ route('admin.budget-codes.edit', $budgetCode) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.budget-codes.destroy', $budgetCode) }}" onsubmit="return confirm('Delete this budget code?')">
                                        @csrf @method('DELETE')
                                        <button class="secondary-button min-h-7 border-red-200 bg-red-50 px-1.5 py-0.5 text-[10px] text-red-700 hover:border-red-300 hover:bg-white">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center">No budget codes available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-list-pager :paginator="$budgetCodes" />
    </div>
</x-layouts.admin>
