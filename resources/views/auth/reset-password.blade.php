@extends('layouts.auth')

@section('title', 'Set a new password')
@section('form-heading', 'Set a new password')

@section('form-content')
    <form class="stack" method="post" action="{{ route('password.reset.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', is_string($email) ? $email : '') }}" autocomplete="username" maxlength="254" required>
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
        </div>
        <div class="field">
            <label for="confirmation">Confirm password</label>
            <input id="confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="button button-full" type="submit">Save password</button>
    </form>
@endsection
