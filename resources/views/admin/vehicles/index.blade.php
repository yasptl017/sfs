<x-layouts.admin title="Vehicles | Forest Inventory" heading="Vehicles" subheading="Cars of the ranges, used for car history on vouchers">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        <form class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('vehicles.store') }}">
            @csrf
            <h2 class="text-base font-semibold text-slate-950">Add vehicle</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-4">
                @if($isDivision)<div><label class="form-label" for="range_id">Range</label><select id="range_id" class="form-select" name="range_id" required><option value="">Choose...</option>@foreach($ranges as $r)<option value="{{ $r->id }}" @selected(old('range_id') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>@endif
                <div><label class="form-label" for="vehicle_model_name">Model</label><input id="vehicle_model_name" class="form-input" name="vehicle_model_name" value="{{ old('vehicle_model_name') }}" required></div>
                <div><label class="form-label" for="vehicle_no">Vehicle no. (GJ-09-AB-1234)</label><input id="vehicle_no" class="form-input" name="vehicle_no" value="{{ old('vehicle_no') }}" required></div>
                <div><label class="form-label" for="holding_officer">Holding officer</label><input id="holding_officer" class="form-input" name="holding_officer" value="{{ old('holding_officer') }}"></div>
            </div>
            <button class="primary-button mt-4" type="submit">Add vehicle</button>
        </form>
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm"><div class="overflow-x-auto"><table class="data-table"><thead><tr>@if($isDivision)<th>Range</th>@endif<th>Model</th><th>Vehicle no.</th><th>Holding officer</th><th>Active</th><th></th></tr></thead><tbody>
            @forelse($vehicles as $v)
                <tr><form method="POST" action="{{ route('vehicles.update', $v) }}">@csrf @method('PUT')<input type="hidden" name="range_id" value="{{ $v->range_id }}">
                    @if($isDivision)<td>{{ $v->range?->name }}</td>@endif
                    <td><input class="form-input min-h-8 py-1" name="vehicle_model_name" value="{{ $v->vehicle_model_name }}" required></td>
                    <td><input class="form-input min-h-8 py-1" name="vehicle_no" value="{{ $v->vehicle_no }}" required></td>
                    <td><input class="form-input min-h-8 py-1" name="holding_officer" value="{{ $v->holding_officer }}"></td>
                    <td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($v->is_active)></td>
                    <td class="whitespace-nowrap"><button class="secondary-button min-h-8 px-3 py-1 text-xs" type="submit">Save</button></form>
                        <form method="POST" action="{{ route('vehicles.destroy', $v) }}" class="inline" onsubmit="return confirm('Delete {{ $v->vehicle_no }}?')">@csrf @method('DELETE')<button class="secondary-button min-h-8 px-3 py-1 text-xs text-red-700" type="submit">Delete</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-500">No vehicles yet.</td></tr>
            @endforelse
        </tbody></table></div></div>
    </div>
</x-layouts.admin>
