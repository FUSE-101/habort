@extends('layouts.app')

@section('title', 'Get a quote estimate')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Quote calculator</span>
        <h1>Get a quote estimate</h1>
        <p class="lead">Enter the weight and size of one parcel. Choose air or sea. The estimate uses sample rates set by the demo admin.</p>
    </div>
</div>

<div class="split split-even-wide">
    <section class="card" aria-labelledby="quote-form-heading">
        <h2 id="quote-form-heading">Parcel details</h2>
        <form method="POST" action="{{ route('quote.calculate') }}" novalidate>
            @csrf
            <div class="field">
                <label for="route_id">Freight type and route</label>
                <select id="route_id" name="route_id" required aria-describedby="route-hint">
                    <option value="">Choose air or sea</option>
                    <optgroup label="Air freight">
                        @foreach ($routes->where('freight_mode', 'air') as $route)
                            <option value="{{ $route->id }}" @selected((string) old('route_id', $input['route_id'] ?? '') === (string) $route->id)>{{ $route->name }} — about {{ $route->transit_days }} days</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Sea freight">
                        @foreach ($routes->where('freight_mode', 'sea') as $route)
                            <option value="{{ $route->id }}" @selected((string) old('route_id', $input['route_id'] ?? '') === (string) $route->id)>{{ $route->name }} — about {{ $route->transit_days }} days</option>
                        @endforeach
                    </optgroup>
                </select>
                <span class="field-hint" id="route-hint">Routes with no active admin rate cannot be quoted.</span>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="weight_kg">Weight of one parcel (kg)</label>
                    <input id="weight_kg" name="weight_kg" type="number" inputmode="decimal" step="0.01" min="0.1" max="5000" value="{{ old('weight_kg', $input['weight_kg'] ?? '') }}" required>
                </div>
                <div class="field">
                    <label for="quantity">How many parcels like this?</label>
                    <input id="quantity" name="quantity" type="number" inputmode="numeric" step="1" min="1" max="100" value="{{ old('quantity', $input['quantity'] ?? 1) }}" required>
                </div>
            </div>

            <fieldset>
                <legend>Size of one parcel (cm)</legend>
                <div class="field-row field-row-3">
                    <div class="field">
                        <label for="length_cm">Length</label>
                        <input id="length_cm" name="length_cm" type="number" inputmode="decimal" step="0.1" min="1" max="500" value="{{ old('length_cm', $input['length_cm'] ?? '') }}" required>
                    </div>
                    <div class="field">
                        <label for="width_cm">Width</label>
                        <input id="width_cm" name="width_cm" type="number" inputmode="decimal" step="0.1" min="1" max="500" value="{{ old('width_cm', $input['width_cm'] ?? '') }}" required>
                    </div>
                    <div class="field">
                        <label for="height_cm">Height</label>
                        <input id="height_cm" name="height_cm" type="number" inputmode="decimal" step="0.1" min="1" max="500" value="{{ old('height_cm', $input['height_cm'] ?? '') }}" required>
                    </div>
                </div>
                <span class="field-hint">Measure the box. For air, a large light box costs more than its real weight.</span>
            </fieldset>

            <button type="submit" class="btn btn-primary btn-large btn-block btn-auto">Show my estimate</button>
        </form>
    </section>

    <section aria-labelledby="quote-result-heading">
        @if ($quote && $calc)
            <div class="card card-accent">
                <div class="card-header">
                    <h2 id="quote-result-heading">Estimate {{ $quote->reference }}</h2>
                    <span class="badge badge-info">Estimate only</span>
                </div>
                <p class="muted">{{ $calc['route']->name }}</p>
                <p style="font-size:2.1rem;font-weight:900;line-height:1.1;margin:0.2rem 0 0.6rem;">{{ \App\Support\Format::money($calc['amount'], $calc['currency']) }}</p>
                <p class="small muted">For {{ $calc['quantity'] }} {{ $calc['quantity'] === 1 ? 'parcel' : 'parcels' }}. Valid for 7 days. This is not a booking or a final invoice.</p>

                <hr>

                <dl class="kv">
                    <dt>Real weight, each</dt>
                    <dd>{{ number_format($calc['weight_kg'], 2) }} kg</dd>
                    <dt>Box volume, each</dt>
                    <dd>{{ number_format($calc['volume_cbm_per_item'], 4) }} CBM</dd>
                    <dt>{{ $calc['pricing_basis'] === 'cbm' ? 'Weight as volume' : 'Size-based weight' }}</dt>
                    <dd>{{ number_format($calc['volumetric_chargeable_per_item'], 3) }} {{ $calc['pricing_basis'] === 'cbm' ? 'CBM' : 'kg' }}</dd>
                    <dt>Chargeable, each</dt>
                    <dd>{{ number_format($calc['chargeable_per_item'], 3) }} {{ $calc['pricing_basis'] === 'cbm' ? 'CBM' : 'kg' }}</dd>
                    <dt>Total chargeable</dt>
                    <dd>{{ number_format($calc['chargeable_quantity'], 3) }} {{ $calc['pricing_basis'] === 'cbm' ? 'CBM' : 'kg' }}</dd>
                    <dt>Rate</dt>
                    <dd>{{ \App\Support\Format::money($calc['unit_price'], $calc['currency']) }} per {{ $calc['pricing_basis'] }}</dd>
                    <dt>Before minimum</dt>
                    <dd>{{ \App\Support\Format::money($calc['subtotal'], $calc['currency']) }}</dd>
                    <dt>Minimum charge</dt>
                    <dd>{{ \App\Support\Format::money($calc['minimum_charge'], $calc['currency']) }}</dd>
                    <dt>Estimate</dt>
                    <dd>{{ \App\Support\Format::money($calc['amount'], $calc['currency']) }}</dd>
                </dl>

                @if ($calc['minimum_applied'])
                    <div class="flash flash-info mt-2 mb-0"><div>The minimum charge applies because the calculated amount is lower.</div></div>
                @endif

                <hr>
                <h3>How we calculated it</h3>
                @if ($calc['pricing_basis'] === 'cbm')
                    <p class="small muted mb-0">Sea freight uses volume. For each parcel we compare the box volume in CBM with the weight divided by 1000 (1 CBM = 1000 kg). We charge the larger number. Then we multiply by the rate and the number of parcels. If that is below the minimum, the minimum applies.</p>
                @else
                    <p class="small muted mb-0">Air freight uses the greater of real weight and size-based weight. Size-based weight is length × width × height ÷ {{ $calc['rate']->volumetric_divisor }}. We multiply the larger number by the rate and the number of parcels. If that is below the minimum, the minimum applies.</p>
                @endif

                <div class="row mt-2">
                    <a class="btn btn-primary btn-auto" href="{{ route('register') }}">Create an account to ship</a>
                    <a class="btn btn-secondary btn-auto" href="{{ route('quote.show') }}">Start again</a>
                </div>
            </div>
        @else
            <div class="card">
                <h2 id="quote-result-heading">What you will see</h2>
                <ul class="stack-sm" style="padding-left:1.1rem;">
                    <li>The estimate in GHS, with the rate used.</li>
                    <li>Real weight, box volume and billable weight or volume.</li>
                    <li>Whether the minimum charge applies.</li>
                    <li>A short note on the formula, so the price is not a mystery.</li>
                </ul>
                <div class="flash flash-info mt-2 mb-0"><div><strong>Demo:</strong> rates, routes and quotes are sample data. No booking is made here.</div></div>
            </div>
        @endif
    </section>
</div>
@endsection
