@extends('layouts.auth')

@section('title', 'Sign in')
@section('form-heading', 'Sign in')
@section('form-intro', 'Access your EcoRise account and donation history.')

@section('form-content')
    <form class="stack" action="{{ route('signin.attempt') }}" method="post">
        @csrf
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label class="check"><input type="checkbox" value="1" name="remember" @checked(old('remember'))> Keep me signed in</label>
        @if (config('app.password_reset_enabled'))
            <a class="text-link" href="{{ route('password.request') }}">Forgot your password?</a>
        @endif
        <button class="button button-full" type="submit">Sign in</button>
    </form>
    <p class="form-footer">New to EcoRise? <a href="{{ route('signup') }}">Create an account</a></p>
@endsection
