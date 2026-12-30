@extends('layouts.app')

@section('title', 'Pre-alerts')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Pre-alerts</span>
        <h1>Tell us what is coming</h1>
        <p class="lead">Register an online order before it reaches the US warehouse. Staff match it when the parcel arrives, so receiving is faster and mistakes are fewer.</p>
    </div>
</div>

<div class="split split-even">
    <section class="card" aria-labelledby="prealert-form-heading">
        <h2 id="prealert-form-heading">New pre-alert</h2>
        <form method="POST" action="{{ route('customer.prealerts.store') }}">
            @csrf
            <div class="field-row">
                <div class="field">
                    <label for="shop">Shop or website</label>
                    <input id="shop" name="shop" type="text" value="{{ old('shop') }}" maxlength="120" placeholder="For example Amazon" required @error('shop') aria-invalid="true" @enderror>
                </div>
                <div class="field">
                    <label for="order_ref">Order number</label>
                    <input id="order_ref" name="order_ref" type="text" value="{{ old('order_ref') }}" maxlength="80" required @error('order_ref') aria-invalid="true" @enderror>
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="expected_arrival_date">Expected arrival in the US</label>
                    <input id="expected_arrival_date" name="expected_arrival_date" type="date" value="{{ old('expected_arrival_date') }}" min="{{ now()->toDateString() }}" max="{{ now()->addDays(90)->toDateString() }}" required @error('expected_arrival_date') aria-invalid="true" @enderror>
                    <span class="field-hint">Within the next 90 days.</span>
                </div>
                <div class="field">
                    <label for="quantity">Number of boxes or items</label>
                    <input id="quantity" name="quantity" type="number" inputmode="numeric" min="1" max="50" value="{{ old('quantity', 1) }}" required>
                </div>
            </div>
            <div class="field">
                <label for="item_description">What are you sending?</label>
                <textarea id="item_description" name="item_description" maxlength="500" required placeholder="For example: one pair of shoes and two books" @error('item_description') aria-invalid="true" @enderror>{{ old('item_description') }}</textarea>
            </div>
            <div class="field">
                <label for="carrier_tracking">Carrier tracking number <span class="optional">(optional)</span></label>
                <input id="carrier_tracking" name="carrier_tracking" type="text" value="{{ old('carrier_tracking') }}" maxlength="100" placeholder="The shop's tracking number, if any">
            </div>
            <button type="submit" class="btn btn-primary btn-large btn-block btn-auto">Save pre-alert</button>
        </form>
    </section>

    <section aria-labelledby="prealert-list-heading">
        <h2 id="prealert-list-heading">Your pre-alerts</h2>
        @forelse ($preAlerts as $preAlert)
            <article class="admin-item">
                <div class="admin-item-head">
                    <div>
                        <strong>{{ $preAlert->shop }}</strong> · <span class="mono">{{ $preAlert->order_ref }}</span>
                        <div class="small muted">Expected {{ \App\Support\Format::date($preAlert->expected_arrival_date) }} · {{ $preAlert->quantity }} {{ Str::plural('item', $preAlert->quantity) }}</div>
                    </div>
                    <span class="badge {{ $preAlert->status === 'matched' ? 'badge-success' : ($preAlert->status === 'cancelled' ? 'badge-neutral' : 'badge-info') }}">{{ $preAlert->statusLabel() }}</span>
                </div>
                <p class="mb-1">{{ $preAlert->item_description }}</p>
                @if ($preAlert->carrier_tracking)
                    <p class="small muted mb-1">Carrier tracking: <span class="mono">{{ $preAlert->carrier_tracking }}</span></p>
                @endif
                @if ($preAlert->parcel)
                    <p class="small mb-1">Matched to parcel <a class="mono strong" href="{{ route('customer.parcels.show', $preAlert->parcel) }}">{{ $preAlert->parcel->tracking_number }}</a></p>
                @endif
                @if ($preAlert->status === 'expected')
                    <form method="POST" action="{{ route('customer.prealerts.cancel', $preAlert) }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-small btn-auto">Cancel pre-alert</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="card">
                <p class="muted mb-0">No pre-alerts yet. Add one on the left when you shop online.</p>
            </div>
        @endforelse
        {{ $preAlerts->links('partials.pagination') }}
    </section>
</div>
@endsection
