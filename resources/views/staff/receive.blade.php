@extends('layouts.app')

@section('title', 'Receive a parcel')

@section('content')
@php $selected = $preAlerts->firstWhere('id', $selectedPreAlert); @endphp
<div class="page-head">
    <div>
        <span class="eyebrow">Staff receiving desk</span>
        <h1>Receive a parcel</h1>
        <p class="lead">Match a pre-alert or create a parcel. The system makes a tracking number and QR code, saves the arrival photo, and records the first customer alert.</p>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.dashboard') }}">← Staff desk</a>
</div>

<div class="split">
    <section class="card" aria-labelledby="receive-form-heading">
        <h2 id="receive-form-heading">Parcel details</h2>
        <form method="POST" action="{{ route('staff.receive.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="pre_alert_id">Match a pre-alert <span class="optional">(optional)</span></label>
                <select id="pre_alert_id" name="pre_alert_id">
                    <option value="">No pre-alert. Create a parcel without one.</option>
                    @foreach ($preAlerts as $preAlert)
                        <option value="{{ $preAlert->id }}" @selected((string) old('pre_alert_id', $selectedPreAlert) === (string) $preAlert->id)>
                            {{ $preAlert->customer->name }} — {{ $preAlert->shop }} {{ $preAlert->order_ref }} — expected {{ \App\Support\Format::date($preAlert->expected_arrival_date) }}
                        </option>
                    @endforeach
                </select>
                <span class="field-hint">The pre-alert must belong to the chosen customer. It will be marked as received.</span>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="customer_id">Customer</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">Choose a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selected?->customer_id) === (string) $customer->id)>{{ $customer->name }} — {{ $customer->email }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="route_id">Route and freight type</label>
                    <select id="route_id" name="route_id" required>
                        <option value="">Choose a route</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route->id }}" @selected((string) old('route_id') === (string) $route->id)>{{ $route->name }} ({{ $route->freight_mode }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="description">What is inside?</label>
                <textarea id="description" name="description" maxlength="500" required placeholder="For example: clothes, shoes and two books">{{ old('description') }}</textarea>
            </div>

            <div class="field-row field-row-3">
                <div class="field">
                    <label for="weight_kg">Weight (kg)</label>
                    <input id="weight_kg" name="weight_kg" type="number" inputmode="decimal" step="0.01" min="0.1" max="2000" value="{{ old('weight_kg') }}" required>
                </div>
                <div class="field">
                    <label for="length_cm">Length (cm)</label>
                    <input id="length_cm" name="length_cm" type="number" inputmode="decimal" step="0.1" min="1" max="300" value="{{ old('length_cm') }}" required>
                </div>
                <div class="field">
                    <label for="width_cm">Width (cm)</label>
                    <input id="width_cm" name="width_cm" type="number" inputmode="decimal" step="0.1" min="1" max="300" value="{{ old('width_cm') }}" required>
                </div>
                <div class="field">
                    <label for="height_cm">Height (cm)</label>
                    <input id="height_cm" name="height_cm" type="number" inputmode="decimal" step="0.1" min="1" max="300" value="{{ old('height_cm') }}" required>
                </div>
                <div class="field">
                    <label for="photo">Arrival photo</label>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" capture="environment" required>
                    <span class="field-hint">JPEG, PNG, WebP or GIF. Up to 5 MB. The photo is resized and saved privately.</span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-large btn-block btn-auto">Receive parcel and make tracking number</button>
            <p class="small muted mt-1 mb-0">The quoted amount is calculated from the active admin rate for the route. The customer gets an unpaid balance for that amount.</p>
        </form>
    </section>

    <aside class="stack">
        <section class="card" aria-labelledby="waiting-heading">
            <h2 id="waiting-heading">Pre-alerts waiting</h2>
            @forelse ($preAlerts as $preAlert)
                <div class="parcel-row">
                    <div class="grow">
                        <strong>{{ $preAlert->customer->name }}</strong>
                        <div class="small">{{ $preAlert->shop }} · <span class="mono">{{ $preAlert->order_ref }}</span></div>
                        <div class="small muted">{{ \Illuminate\Support\Str::limit($preAlert->item_description, 70) }} · expected {{ \App\Support\Format::date($preAlert->expected_arrival_date) }}</div>
                    </div>
                    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.receive.create', ['pre_alert_id' => $preAlert->id]) }}">Use</a>
                </div>
            @empty
                <p class="muted mb-0">No pre-alerts are waiting.</p>
            @endforelse
        </section>
        <div class="card card-flat">
            <h3>Privacy</h3>
            <p class="small muted mb-0">Arrival photos are stored outside the public web folder. Only the customer, staff and the demo admin can open them. The public tracking page shows no photo.</p>
        </div>
    </aside>
</div>
@endsection
