<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestLink(): View
    {
        abort_unless(config('app.password_reset_enabled'), 404);

        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        abort_unless(config('app.password_reset_enabled'), 404);

        $credentials = $request->validate(['email' => ['required', 'email', 'max:254']]);
        Password::sendResetLink($credentials);

        return back()->with('status', 'If that email belongs to an account, we sent a password reset link.');
    }

    public function reset(Request $request, string $token): View
    {
        abort_unless(config('app.password_reset_enabled'), 404);

        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('app.password_reset_enabled'), 404);

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'confirmed', 'max:72', PasswordRule::defaults()],
        ]);

        $status = Password::reset($validated, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Request a new one.']);
        }

        return redirect()->route('signin')->with('status', 'Your password was reset. You can now sign in.');
    }
}
