<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->limit(150, '')->toString());

        $users = User::query()
            ->where('user_type', 'user')
            ->when($search !== '', fn ($members) => $members->where(
                fn ($matches) => $matches->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"),
            ))
            ->withSum(['supports as total_donated' => fn ($donations) => $donations
                ->countedTowardTotals()->where('status', 'completed')->where('currency', 'BDT')], 'amount')
            ->orderBy('id')
            ->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $user->update(['user_status' => $validated['status']]);

        return redirect()->route('admin.users.index')
            ->with('status', 'User status updated.');
    }
}
