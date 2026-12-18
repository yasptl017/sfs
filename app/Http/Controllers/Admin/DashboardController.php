<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        if ($user->isScanner()) {
            return redirect()->route('scan.index');
        }
        if ($user->isAcf()) {
            return redirect()->route('acf.index');
        }
        return view('admin.dashboard', [
            'rangeCount' => $user->isDivision() ? $user->ranges()->count() : null,
            'divisionCount' => $user->isAdmin() ? User::query()->where('role', 'division')->count() : null,
            'recentRanges' => $user->isDivision()
                ? $user->ranges()->latest()->limit(5)->get()
                : collect(),
            'profile' => $user->getOrCreateOfficeProfile(),
            'user' => $user,
            'overLimit' => $user->isDivision() ? \App\Support\PartyLimits::overLimit($user, \App\Support\CurrentFinancialYear::id()) : collect(),
        ]);
    }
}
