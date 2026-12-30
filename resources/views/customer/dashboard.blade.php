@extends('layouts.app')

@section('title', 'Customer dashboard')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Customer area</span>
        <h1>Hello, {{ auth()->user()->name }}</h1>
        <p class="lead">See what is moving, what needs payment, and what we received at the warehouse.</p>
    </div>
    <a class="btn btn-primary btn-auto" href="{{ route('customer.prealerts.index') }}">Add a pre-alert</a>
</div>

<div class="stats mb-3">
    <div class="stat">
        <div class="stat-label">Active parcels</div>
        <div class="stat-value">{{ $metrics['active'] }}</div>
        <div class="stat-note">Not delivered yet</div>
    </div>
    <div class="stat">
        <div class="stat-label">Balance due</div>
        <div class="stat-value" style="font-size:1.15rem;">{{ \App\Support\Format::money($metrics['unpaid']) }}</div>
        <div class="stat-note">Unpaid parcels only</div>
    </div>
    <div class="stat">
        <div class="stat-label">Unread alerts</div>
        <div class="stat-value">{{ $metrics['unread'] }}</div>
        <div class="stat-note"><a href="{{ route('customer.alerts.index') }}">Open alerts</a></div>
    </div>
    <div class="stat">
        <div class="stat-label">Pre-alerts waiting</div>
        <div class="stat-value">{{ $metrics['prealerts'] }}</div>
        <div class="stat-note">Not received yet</div>
    </div>
    <div class="stat">
        <div class="stat-label">Combine requests</div>
        <div class="stat-value">{{ $metrics['requests'] }}</div>
        <div class="stat-note">Waiting for staff</div>
    </div>
</div>

<div class="split">
    <section class="card" aria-labelledby="recent-parcels-heading">
        <div class="card-header">
            <h2 id="recent-parcels-heading">Your latest parcels</h2>
            <a href="{{ route('customer.parcels.index') }}">See all</a>
        </div>

        @forelse ($parcels as $parcel)
            @php $lastEvent = $parcel->events->last(); @endphp
            <div class="parcel-row">
                <div class="grow">
                    <div class="parcel-tracking mono">{{ $parcel->tracking_number }}</div>
                    <div class="parcel-route">{{ $parcel->description }} · {{ $parcel->route->name }}</div>
                    <div class="badge-list mt-1">
                        <span class="badge badge-info">{{ $parcel->statusLabelText() }}</span>
                        @if ($parcel->is_delayed)<span class="badge badge-danger">Delayed</span>@endif
                        @if ($parcel->parent)<span class="badge badge-neutral">Inside {{ $parcel->parent->tracking_number }}</span>@endif
                        @if ($parcel->is_consolidated)<span class="badge badge-neutral">Combined parcel</span>@endif
                        @if ($parcel->payment_status === 'unpaid' && (float) $parcel->balance_due > 0)<span class="badge badge-warn">Unpaid</span>@endif
                    </div>
                    @if ($lastEvent)
                        <p class="small muted mb-0 mt-1">Last update: {{ \App\Support\Format::dateTime($lastEvent->occurred_at) }} — {{ $lastEvent->note ?: ($lastEvent->statusLabel() ?? 'Update') }}</p>
                    @endif
                </div>
                <div class="row">
                    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.parcels.show', $parcel) }}">View parcel</a>
                </div>
            </div>
        @empty
            <p class="muted mb-1">You have no parcels yet. Staff create a parcel when your order reaches the US warehouse.</p>
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.prealerts.index') }}">Register a pre-alert first</a>
        @endforelse
    </section>

    <aside class="stack">
        @include('partials.next-sailing', ['nextSailing' => $nextSailing])
        <div class="stack-sm">
            <a class="tile-link" href="{{ route('customer.consolidations.index') }}">
                <span>Combine parcels<small>See the estimated saving before you ask</small></span>
                <span class="arrow" aria-hidden="true">›</span>
            </a>
            <a class="tile-link" href="{{ route('customer.alerts.index') }}">
                <span>Alert choices<small>Pick in-app, SMS, WhatsApp or email for each alert type</small></span>
                <span class="arrow" aria-hidden="true">›</span>
            </a>
            <a class="tile-link" href="{{ route('support.show') }}">
                <span>Support chat<small>Ask about a tracking number or speak to staff</small></span>
                <span class="arrow" aria-hidden="true">›</span>
            </a>
        </div>
    </aside>
</div>
@endsection
