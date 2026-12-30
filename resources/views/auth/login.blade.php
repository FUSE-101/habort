@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-card">
    <div class="page-head">
        <div>
            <span class="eyebrow">Account</span>
            <h1>Sign in</h1>
            <p class="lead">Use a demo account or your own sample account.</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="check mb-2">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Keep me signed in on this device</span>
            </label>
            <button type="submit" class="btn btn-primary btn-large btn-block">Sign in</button>
        </form>
        <div class="row row-between mt-2">
            <a href="{{ route('password.request') }}">Forgot password?</a>
            <a href="{{ route('register') }}">Create a customer account</a>
        </div>
    </div>

    <div class="demo-accounts">
        <strong>Demo accounts</strong> · all use the password <code>Demo1234!</code>
        <ul style="margin:0.4rem 0 0;padding-left:1.1rem;">
            <li>Customer: <code>ama@demo.hobort.test</code> (Ama has sample parcels and pre-alerts)</li>
            <li>Staff: <code>staff@demo.hobort.test</code></li>
            <li>Admin: <code>admin@demo.hobort.test</code></li>
        </ul>
        <p class="small muted mb-0 mt-1">These accounts exist only in this unofficial demo.</p>
    </div>
</div>
@endsection
