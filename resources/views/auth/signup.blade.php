@extends('layouts.auth')

@section('title', 'Create an account')
@section('form-heading', 'Join EcoRise')
@section('form-intro', 'Create an account to donate. An administrator will review your registration.')

@section('form-content')
    <form class="stack" action="{{ route('signup.store') }}" method="post">
        @csrf
        <div class="field">
            <label for="name">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required>
        </div>
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-hint" required>
            <small id="password-hint">Use at least 12 characters.</small>
        </div>
        <div class="field">
            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="button button-full" type="submit">Create account</button>
    </form>
    <p class="form-footer">Already have an account? <a href="{{ route('signin') }}">Sign in</a></p>
@endsection
