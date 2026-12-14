<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showSignin(): View
    {
        return view('auth.signin');
    }

    public function signin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $signedIn = Auth::attemptWhen($credentials, fn (User $user) => $user->isActive(), $request->boolean('remember'));

        if (! $signedIn) {
            throw ValidationException::withMessages([
                'email' => 'We could not sign you in. Check your details and make sure your account has been approved.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->isAdmin() ? 'admin.home' : 'dashboard'));
    }

    public function showSignup(): View
    {
        return view('auth.signup');
    }

    public function signup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::defaults()],
        ]);

        User::create($validated + ['user_type' => 'user', 'user_status' => 'inactive']);

        return redirect()->route('signin')->with('status', 'Your account has been created. An administrator will review it before you can sign in.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
