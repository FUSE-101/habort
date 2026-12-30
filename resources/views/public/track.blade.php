@extends('layouts.app')

@section('title', 'Track a parcel')

@section('content')
<div class="narrow">
    <div class="page-head">
        <div>
            <span class="eyebrow">Tracking</span>
            <h1>Track a parcel</h1>
            <p class="lead">Enter the tracking number from your receipt, message or QR code. You do not need an account to see the public timeline.</p>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('track.form') }}">
            <div class="field">
                <label for="number">Tracking number</label>
                <input id="number" name="number" type="text" value="{{ old('number', request('number')) }}" placeholder="For example HB-100001" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                <span class="field-hint">The number starts with HB- and has six digits.</span>
            </div>
            <button type="submit" class="btn btn-primary btn-large btn-block btn-auto">Track parcel</button>
        </form>
    </div>

    <div class="card card-flat mt-2">
        <h2>Sample parcels to try</h2>
        <p class="small muted">All parcels in this demo are made up. Try one of these:</p>
        <div class="row">
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.show', 'HB-100001') }}">HB-100001 · at warehouse</a>
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.show', 'HB-100004') }}">HB-100004 · out for delivery</a>
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.show', 'HB-100005') }}">HB-100005 · delayed at customs</a>
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.show', 'HB-100006') }}">HB-100006 · delivered</a>
        </div>
    </div>

    <p class="small muted mt-2">Public tracking hides your photos, signature, contact details and payment information. Sign in to see those on your own parcels.</p>
</div>
@endsection
