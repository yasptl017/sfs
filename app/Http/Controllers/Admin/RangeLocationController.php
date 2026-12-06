<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RangeLocation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RangeLocationController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeDivision($request);
        $ranges = $request->user()->ranges()->orderBy('name')->get();

        return view('admin.range-locations.index', [
            'ranges' => $ranges,
            'placeYears' => $this->placeYears(),
            'locations' => RangeLocation::query()
                ->whereIn('range_id', $ranges->pluck('id'))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search')->trim();

                    $query->where(function ($query) use ($search) {
                        $query->where('round', 'like', "%{$search}%")
                            ->orWhere('beat', 'like', "%{$search}%")
                            ->orWhere('place', 'like', "%{$search}%")
                            ->orWhere('place_year', 'like', "%{$search}%")
                            ->orWhereHas('range', fn ($range) => $range->where('name', 'like', "%{$search}%"));
                    });
                })
                ->with('range')
                ->orderBy('range_id')->orderBy('round')->orderBy('beat')->orderBy('place')
                ->tap(fn ($q) => \App\Support\ListTools::sort($q, $request, [
                    'range' => fn ($q, $d) => $q->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'range_locations.range_id'), $d),
                    'round' => ['round', 'beat', 'place'], 'beat' => ['beat', 'place'], 'place' => 'place', 'ha' => 'hectares', 'year' => 'place_year',
                ]))
                ->tap(function ($q) use ($request) {
                    if ($format = \App\Support\ListTools::exportFormat($request)) {
                        throw new \Illuminate\Http\Exceptions\HttpResponseException(\App\Support\ListTools::export($format, 'Plantation places', [
                            ['Range', fn ($l) => $l->range?->name], ['Round', 'round'], ['Beat', 'beat'], ['Place', 'place'], ['Hectares', 'hectares', 'number'], ['Year', 'place_year'],
                        ], $q->lazy(1000), \App\Support\ListTools::filterLines($request, ['search' => 'Search'])));
                    }
                })
                ->paginate(\App\Support\ListTools::perPage($request, 50))
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDivision($request);
        RangeLocation::query()->create($this->validated($request));

        return back()->with('status', 'Range location added successfully.');
    }

    public function update(Request $request, RangeLocation $location): RedirectResponse
    {
        $this->authorizeLocation($request, $location);
        $location->update($this->validated($request, $location));

        return back()->with('status', 'Range location updated successfully.');
    }

    public function destroy(Request $request, RangeLocation $location): RedirectResponse
    {
        $this->authorizeLocation($request, $location);
        $location->delete();

        return back()->with('status', 'Range location removed successfully.');
    }

    private function validated(Request $request, ?RangeLocation $current = null): array
    {
        $place = trim((string) $request->input('place'));
        $data = $request->validate([
            'range_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('division_id', $request->user()->id)->where('role', 'range'))],
            'round' => ['required', 'string', 'max:255'],
            'beat' => ['required', 'string', 'max:255'],
            'place' => ['required', 'string', 'max:255'],
            'hectares' => ['nullable', 'numeric', 'min:0'],
            'place_year' => ['nullable', Rule::in($this->placeYears())],
        ]);
        // a place name is unique across the whole division, so plot-wise expenditure can never mix two plots ('-' = no place)
        if ($place !== '-' && $place !== '') {
            $rangeIds = $request->user()->ranges()->pluck('id');
            $clash = RangeLocation::whereIn('range_id', $rangeIds)->whereRaw('LOWER(TRIM(place)) = ?', [mb_strtolower($place)])
                ->when($current, fn ($q) => $q->whereKeyNot($current->id))->first();
            if ($clash) {
                throw \Illuminate\Validation\ValidationException::withMessages(['place' => "The place \"$place\" already exists in this division (".($clash->range?->name ?? 'another range').", round {$clash->round}, beat {$clash->beat}). Place names must be unique."]);
            }
        }

        return $data;
    }

    private function authorizeDivision(Request $request): void
    {
        abort_unless($request->user()->isDivision(), 403);
    }

    /** @return array<int, string> */
    private function placeYears(): array
    {
        $year = (int) now()->format('Y');
        $financialYearStart = (int) now()->format('n') < 4 ? $year - 1 : $year;

        return collect(range($financialYearStart - 30, $financialYearStart + 30))
            ->map(fn (int $start) => sprintf('%d-%02d', $start, ($start + 1) % 100))
            ->all();
    }

    private function authorizeLocation(Request $request, RangeLocation $location): void
    {
        $this->authorizeDivision($request);
        abort_unless($location->range?->division_id === $request->user()->id, 403);
    }
}
