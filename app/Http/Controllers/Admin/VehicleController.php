<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Vehicles (cars) of the ranges: a range keeps its own; the Division sees and may edit all of its ranges'. */
class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        abort_unless($u->isDivision() || $u->isRange(), 403);
        $ranges = $u->isDivision() ? $u->units() : collect([(object) ['id' => $u->id, 'name' => $u->name]]);

        return view('admin.vehicles.index', ['ranges' => $ranges, 'vehicles' => Vehicle::with('range')->whereIn('range_id', $ranges->pluck('id'))->orderBy('range_id')->orderBy('vehicle_no')->get(), 'isDivision' => $u->isDivision()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Vehicle::create($this->valid($request));

        return back()->with('status', 'Vehicle added.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->owns($request, $vehicle->range_id);
        $vehicle->update($this->valid($request, $vehicle));

        return back()->with('status', 'Vehicle updated.');
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->owns($request, $vehicle->range_id);
        if (\App\Models\Voucher::where('vehicle_id', $vehicle->id)->exists()) {
            return back()->withErrors(['vehicle' => "{$vehicle->vehicle_no} is used on vouchers and cannot be deleted."]);
        }
        $vehicle->delete();

        return back()->with('status', 'Vehicle deleted.');
    }

    private function owns(Request $request, int $rangeId): void
    {
        $u = $request->user();
        abort_unless(($u->isRange() && $u->id === $rangeId) || ($u->isDivision() && $u->unitIds()->contains($rangeId)), 403);
    }

    private function valid(Request $request, ?Vehicle $vehicle = null): array
    {
        $u = $request->user();
        abort_unless($u->isDivision() || $u->isRange(), 403);
        $request->merge(['vehicle_no' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('vehicle_no')))]);
        $d = $request->validate([
            'range_id' => [$u->isDivision() ? 'required' : 'nullable', 'integer'],
            'vehicle_model_name' => ['required', 'string', 'max:255'],
            'vehicle_no' => ['required', 'regex:'.Vehicle::NUMBER_PATTERN, Rule::unique('vehicles', 'vehicle_no')->ignore($vehicle?->id)],
            'holding_officer' => ['nullable', 'string', 'max:255'],
        ], ['vehicle_no.regex' => 'Vehicle number must look like GJ-09-AB-1234 (state-district-series-number, with hyphens).']);
        $d['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : ($vehicle?->is_active ?? true);
        $d['range_id'] = $u->isRange() ? $u->id : (int) $d['range_id'];
        $this->owns($request, $d['range_id']);

        return $d;
    }
}
