<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Support;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.home', [
            'totalCampaigns' => Campaign::published()->count(),
            'totalUsers' => User::where('user_type', 'user')->count(),
            'totalDonations' => Support::countedTowardTotals()->where('status', 'completed')->where('currency', 'BDT')->sum('amount'),
            'pendingUsers' => User::where('user_type', 'user')->where('user_status', 'inactive')->count(),
            'recentDonations' => Support::with('user:id,name', 'campaign:id,title')->latest('supported_at')->orderByDesc('id')->limit(8)->get(),
        ]);
    }
}
