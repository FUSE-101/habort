@extends('layouts.app')

@section('title', 'Create a customer account')

@section('content')
<div class="auth-card">
    <div class="page-head">
        <div>
            <span class="eyebrow">Customer account</span>
            <h1>Create an account</h1>
            <p class="lead">Keep your parcels, pre-alerts, payments and alert choices in one place. Use sample details in this demo.</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" @enderror>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="150" required @error('email') aria-invalid="true" @enderror>
                </div>
                <div class="field">
                    <label for="phone">Phone number</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" placeholder="+233 20 000 0000" required @error('phone') aria-invalid="true" @enderror>
                    <span class="field-hint">SMS and WhatsApp alerts are simulated. No message is sent.</span>
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required @error('password') aria-invalid="true" @enderror>
                    <span class="field-hint">At least 8 characters, with letters and numbers.</span>
                </div>
                <div class="field">
                    <label for="password_confirmation">Repeat password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-large btn-block">Create my demo account</button>
        </form>
        <p class="small muted mt-2 mb-0">By creating an account you use this unofficial demo only. Do not enter real payment details. <a href="{{ route('login') }}">Already have an account? Sign in</a></p>
    </div>
</div>
@endsection
