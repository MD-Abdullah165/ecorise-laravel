@extends('layouts.auth')

@section('title', 'Change password')
@section('form-heading', 'Change password')

@section('form-content')
    <form class="stack" action="{{ route('password.update') }}" method="post">
        @csrf
        <div class="field">
            <label for="current-password">Current password</label>
            <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="new-password">New password</label>
            <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-hint" required>
            <small id="password-hint">Use at least 12 characters.</small>
        </div>
        <div class="field">
            <label for="password-confirmation">Confirm new password</label>
            <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="button button-full" type="submit">Update password</button>
    </form>
    <p class="form-footer"><a href="{{ route('dashboard') }}">Back to my account</a></p>
@endsection
