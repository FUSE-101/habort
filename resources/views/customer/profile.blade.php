@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Profile</span>
        <h1>Your details</h1>
        <p class="lead">Keep your contact details correct. Alerts for SMS and WhatsApp go to your phone number, but sending is simulated in this demo.</p>
    </div>
</div>

<div class="split split-even">
    <section class="card" aria-labelledby="details-heading">
        <h2 id="details-heading">Contact details</h2>
        <form method="POST" action="{{ route('customer.profile.update') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required>
            </div>
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="150" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" required>
            </div>
            <button type="submit" class="btn btn-primary btn-auto">Save details</button>
        </form>
    </section>

    <section class="card" aria-labelledby="password-heading">
        <h2 id="password-heading">Change password</h2>
        <form method="POST" action="{{ route('customer.profile.password') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                <span class="field-hint">At least 8 characters, with letters and numbers.</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Repeat new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-secondary btn-auto">Update password</button>
        </form>
    </section>
</div>
@endsection
