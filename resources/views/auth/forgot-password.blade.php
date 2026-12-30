@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="auth-card">
    <div class="page-head">
        <div>
            <span class="eyebrow">Account help</span>
            <h1>Forgot your password?</h1>
            <p class="lead">Enter your account email. This demo does not send real email. It shows the reset link on this page instead.</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus @error('email') aria-invalid="true" @enderror>
            </div>
            <button type="submit" class="btn btn-primary btn-large btn-block">Make a reset link</button>
        </form>

        @if (session('demo_reset_link'))
            <div class="flash flash-warn mt-2 mb-0">
                <div>
                    <strong>Demo reset link</strong> (simulated email):
                    <p class="mt-1 mb-1"><a href="{{ session('demo_reset_link') }}" class="strong">Open reset password page</a></p>
                    <span class="small">The link works once and expires in 60 minutes. In a real app this link is sent by email.</span>
                </div>
            </div>
        @endif

        <p class="small mt-2 mb-0"><a href="{{ route('login') }}">Back to sign in</a></p>
    </div>
</div>
@endsection
