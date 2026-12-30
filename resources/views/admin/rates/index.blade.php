@extends('layouts.app')

@section('title', 'Manage rates')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Admin · Rates</span>
        <h1>Rates</h1>
        <p class="lead">Set air and sea rates. A new quote uses the newest active rate that is effective today. Old parcels keep the amount quoted when they were received.</p>
    </div>
</div>

<div class="split">
    <section aria-labelledby="rate-list-heading">
        <h2 id="rate-list-heading">Rate table</h2>
        @forelse ($rates as $rate)
            <article class="admin-item">
                <div class="admin-item-head">
                    <div>
                        <strong>{{ $rate->route->name }}</strong>
                        <div class="small muted">{{ $rate->route->modeLabel() }} · {{ $rate->basisLabel() }}</div>
                    </div>
                    <span class="badge {{ $rate->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $rate->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <dl class="kv">
                    <dt>Price per {{ $rate->pricing_basis }}</dt><dd>{{ \App\Support\Format::money($rate->unit_price) }} / {{ $rate->pricing_basis }}</dd>
                    <dt>Minimum charge</dt><dd>{{ \App\Support\Format::money($rate->minimum_charge) }}</dd>
                    <dt>Size divisor</dt><dd>{{ $rate->volumetric_divisor }} {{ $rate->pricing_basis === 'cbm' ? '(sea uses weight ÷ 1000 for the weight-based volume)' : '(air: cm³ per kg)' }}</dd>
                    <dt>Effective</dt><dd>{{ \App\Support\Format::date($rate->effective_from) }} to {{ $rate->effective_to ? \App\Support\Format::date($rate->effective_to) : 'no end date' }}</dd>
                </dl>
                <div class="row mb-1">
                    <form method="POST" action="{{ route('admin.rates.toggle', $rate) }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-small btn-auto">{{ $rate->is_active ? 'Switch off' : 'Switch on' }}</button>
                    </form>
                    <span class="small muted">Switching on a current rate switches off other current rates on the same route.</span>
                </div>

                <details class="edit-panel">
                    <summary>Edit rate</summary>
                    <div class="edit-body">
                        <form method="POST" action="{{ route('admin.rates.update', $rate) }}">
                            @csrf
                            <div class="field-row">
                                <div class="field">
                                    <label for="rate-unit-{{ $rate->id }}">Price per {{ $rate->pricing_basis }}</label>
                                    <input id="rate-unit-{{ $rate->id }}" name="unit_price" type="number" inputmode="decimal" step="0.01" min="0.01" max="100000" value="{{ $rate->unit_price }}" required>
                                </div>
                                <div class="field">
                                    <label for="rate-min-{{ $rate->id }}">Minimum charge</label>
                                    <input id="rate-min-{{ $rate->id }}" name="minimum_charge" type="number" inputmode="decimal" step="0.01" min="0" max="100000" value="{{ $rate->minimum_charge }}" required>
                                </div>
                            </div>
                            <div class="field-row">
                                <div class="field">
                                    <label for="rate-from-{{ $rate->id }}">Effective from</label>
                                    <input id="rate-from-{{ $rate->id }}" name="effective_from" type="date" value="{{ $rate->effective_from->format('Y-m-d') }}" required>
                                </div>
                                <div class="field">
                                    <label for="rate-to-{{ $rate->id }}">Effective to <span class="optional">(optional)</span></label>
                                    <input id="rate-to-{{ $rate->id }}" name="effective_to" type="date" value="{{ $rate->effective_to?->format('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="field">
                                <label for="rate-div-{{ $rate->id }}">Size divisor</label>
                                <input id="rate-div-{{ $rate->id }}" name="volumetric_divisor" type="number" min="1000" max="10000" value="{{ $rate->volumetric_divisor }}" required>
                                <span class="field-hint">Air: length × width × height ÷ divisor gives size-based kg. Sea: not used because sea compares CBM with weight ÷ 1000.</span>
                            </div>
                            <input type="hidden" name="is_active" value="0">
                            <label class="check mb-2">
                                <input type="checkbox" name="is_active" value="1" @checked($rate->is_active)>
                                <span>Rate is active</span>
                            </label>
                            <button type="submit" class="btn btn-primary btn-auto">Save rate</button>
                        </form>
                    </div>
                </details>
            </article>
        @empty
            <div class="card"><p class="muted mb-0">No rates yet. Add one on the right.</p></div>
        @endforelse
    </section>

    <aside>
        <section class="card card-accent" aria-labelledby="new-rate-heading">
            <h2 id="new-rate-heading">Add a rate</h2>
            <form method="POST" action="{{ route('admin.rates.store') }}">
                @csrf
                <div class="field">
                    <label for="route_id">Route</label>
                    <select id="route_id" name="route_id" required>
                        <option value="">Choose a route</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route->id }}" @selected((string) old('route_id') === (string) $route->id)>{{ $route->name }} ({{ $route->freight_mode }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="pricing_basis">Pricing basis</label>
                        <select id="pricing_basis" name="pricing_basis" required>
                            <option value="kg" @selected(old('pricing_basis') === 'kg')>Per kg (air)</option>
                            <option value="cbm" @selected(old('pricing_basis') === 'cbm')>Per CBM (sea)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="unit_price">Price</label>
                        <input id="unit_price" name="unit_price" type="number" inputmode="decimal" step="0.01" min="0.01" max="100000" value="{{ old('unit_price') }}" required placeholder="For example 120.00">
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="minimum_charge">Minimum charge</label>
                        <input id="minimum_charge" name="minimum_charge" type="number" inputmode="decimal" step="0.01" min="0" max="100000" value="{{ old('minimum_charge', '180.00') }}" required>
                    </div>
                    <div class="field">
                        <label for="volumetric_divisor">Size divisor</label>
                        <input id="volumetric_divisor" name="volumetric_divisor" type="number" min="1000" max="10000" value="{{ old('volumetric_divisor', 6000) }}" required>
                        <span class="field-hint">Air normally uses 6000. Sea ignores it.</span>
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="effective_from">Effective from</label>
                        <input id="effective_from" name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label for="effective_to">Effective to <span class="optional">(optional)</span></label>
                        <input id="effective_to" name="effective_to" type="date" value="{{ old('effective_to') }}">
                    </div>
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="check mb-2">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                    <span>Make this rate active now</span>
                </label>
                <button type="submit" class="btn btn-primary btn-block">Create rate</button>
            </form>
            <p class="small muted mt-1 mb-0">Basis must match the route: kg for air, CBM for sea. A future start date does not switch off the current rate early.</p>
        </section>
        <div class="card card-flat mt-2">
            <p class="small muted mb-0"><strong>Demo:</strong> all prices are sample GHS values. There is no live exchange rate and no real billing.</p>
        </div>
    </aside>
</div>
@endsection
