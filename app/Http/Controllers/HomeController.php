<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'campaigns' => Campaign::published()->latest()->orderByDesc('id')->limit(3)->get(),
        ]);
    }

    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->isAdmin() ? 'admin.home' : 'dashboard');
    }
}
