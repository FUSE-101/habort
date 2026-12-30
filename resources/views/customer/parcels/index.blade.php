@extends('layouts.app')

@section('title', 'My parcels')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">My parcels</span>
        <h1>My parcels</h1>
        <p class="lead">Every parcel has its own tracking number and QR code. Combined parcels also appear here with the smaller parcels inside them.</p>
    </div>
    <a class="btn btn-secondary btn-auto" href="{{ route('customer.prealerts.index') }}">Add a pre-alert</a>
</div>

@forelse ($parcels as $parcel)
    <article class="card mb-2">
        <div class="row row-between">
            <div class="grow">
                <div class="parcel-tracking mono">{{ $parcel->tracking_number }}</div>
                <p class="mb-1">{{ $parcel->description }}</p>
                <p class="parcel-route mb-1">{{ $parcel->route->name }} · {{ $parcel->route->modeLabel() }} · Received {{ \App\Support\Format::date($parcel->received_at) }}</p>
                <div class="badge-list">
                    <span class="badge badge-info">{{ $parcel->statusLabelText() }}</span>
                    @if ($parcel->is_delayed)<span class="badge badge-danger">Delayed</span>@endif
                    @if ($parcel->payment_status === 'paid')<span class="badge badge-success">Paid</span>@endif
                    @if ($parcel->payment_status === 'unpaid')<span class="badge badge-warn">Unpaid {{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</span>@endif
                    @if ($parcel->payment_status === 'consolidated')<span class="badge badge-neutral">Included in combined parcel</span>@endif
                    @if ($parcel->parent)<span class="badge badge-neutral">Inside {{ $parcel->parent->tracking_number }}</span>@endif
                    @if ($parcel->is_consolidated)<span class="badge badge-neutral">Combined parcel</span>@endif
                </div>
            </div>
            <div class="stack-sm">
                <a class="btn btn-primary btn-small btn-auto" href="{{ route('customer.parcels.show', $parcel) }}">View and track</a>
                @if ($parcel->payment_status === 'unpaid' && (float) $parcel->balance_due > 0 && ! $parcel->isMergedChild())
                    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.payments.create', $parcel) }}">Pay in test mode</a>
                @endif
            </div>
        </div>
    </article>
@empty
    <div class="card">
        <h2>No parcels yet</h2>
        <p class="muted">When staff receive your first parcel at the US warehouse, it will show here with a tracking number and an arrival photo.</p>
        <a class="btn btn-primary btn-auto" href="{{ route('customer.prealerts.index') }}">Register a pre-alert</a>
    </div>
@endforelse

{{ $parcels->links('partials.pagination') }}
@endsection
