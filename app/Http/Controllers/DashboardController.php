<?php

namespace App\Http\Controllers;

use App\Models\Support;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $status = in_array($status, Support::STATUSES, true) ? $status : null;

        $supports = $user->supports()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->with('campaign:id,title,archived_at')
            ->latest('supported_at')
            ->orderByDesc('id')->paginate(12)->appends(['status' => $status]);

        return view('user.dashboard', [
            'user' => $user,
            'supports' => $supports,
            'status' => $status,
            'statuses' => Support::STATUSES,
            'totalDonated' => $user->supports()->countedTowardTotals()->where('status', 'completed')->where('currency', 'BDT')->sum('amount'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Name cannot be empty.',
        ]);

        $request->user()->update($validated);

        return redirect()->route('dashboard')
            ->with('status', 'Profile updated successfully.');
    }
}
