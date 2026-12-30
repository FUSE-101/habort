@extends('layouts.app')

@section('title', 'Choose a new password')

@section('content')
<div class="auth-card">
    <div class="page-head">
        <div>
            <span class="eyebrow">Account help</span>
            <h1>Choose a new password</h1>
            <p class="lead">This is the demo reset page, opened from the simulated email link.</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required @error('password') aria-invalid="true" @enderror>
                <span class="field-hint">At least 8 characters, with letters and numbers.</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Repeat new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary btn-large btn-block">Save new password</button>
        </form>
    </div>
</div>
@endsection
