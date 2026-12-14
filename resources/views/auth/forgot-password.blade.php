@extends('layouts.auth')

@section('title', 'Reset password')
@section('form-heading', 'Reset password')
@section('form-intro', 'Enter your email address and we’ll send you a reset link.')

@section('form-content')
    <form class="stack" method="post" action="{{ route('password.email') }}">
        @csrf
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
        </div>
        <button class="button button-full" type="submit">Send reset link</button>
    </form>
    <p class="form-footer"><a href="{{ route('signin') }}">Back to sign in</a></p>
@endsection
