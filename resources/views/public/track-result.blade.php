@extends('layouts.app')

@section('title', 'Track ' . $parcel->tracking_number)

@section('content')
<div class="narrow">
    <div class="page-head">
        <div>
            <span class="eyebrow">Tracking result</span>
            <h1>Parcel {{ $parcel->tracking_number }}</h1>
        </div>
        <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.form') }}">Track another</a>
    </div>

    <div class="parcel-hero mb-2">
        <div>
            <div class="badge-list mb-1">
                <span class="badge badge-solid">{{ $parcel->statusLabelText() }}</span>
                <span class="badge badge-neutral">{{ $parcel->route->modeLabel() }}</span>
                @if ($parcel->is_delayed)
                    <span class="badge badge-danger">Delayed</span>
                @endif
            </div>
            <p class="muted mb-1">{{ $parcel->route->origin }} to {{ $parcel->route->destination }} · {{ $parcel->route->name }}</p>
            @if ($parcel->parent)
                <div class="flash flash-info mb-2"><div>This parcel was packed into combined parcel <a class="strong mono" href="{{ route('track.show', $parcel->parent->tracking_number) }}">{{ $parcel->parent->tracking_number }}</a>. Follow that number for delivery updates.</div></div>
            @endif
            @if ($parcel->is_consolidated)
                <p class="muted mb-1">This is a combined parcel. It holds {{ $parcel->children->count() ?: 'several' }} smaller parcels.</p>
            @endif
            @if ($parcel->is_delayed)
                <div class="flash flash-error mb-2"><div><strong>Delay:</strong> {{ $parcel->delay_reason ?: 'A new time is being confirmed.' }}</div></div>
            @endif
            @if ($parcel->status === 'delivered' && $parcel->proof)
                <div class="flash flash-success mb-0"><div><strong>Delivered</strong> {{ \App\Support\Format::dateTime($parcel->delivered_at) }}. Proof of delivery: {{ $parcel->proof->methodLabel() }}. The signature and recipient details are private.</div></div>
            @endif
        </div>
        <div class="text-center">
            <div class="qr-box" aria-hidden="true">{!! $qrSvg ?? '' !!}</div>
            <p class="qr-caption">Scan to open this page</p>
        </div>
    </div>

    @include('partials.status-steps', ['parcel' => $parcel, 'statuses' => $statuses])

    <section class="card" aria-labelledby="timeline-heading">
        <h2 id="timeline-heading">Timeline</h2>
        @include('partials.timeline', ['events' => $parcel->events, 'showCreator' => false])
    </section>

    <div class="card card-flat mt-2">
        <p class="small muted mb-1">Tracking is public. Photos, signature, recipient name, contact details and payment information are hidden.</p>
        <p class="small mb-0">This is an unofficial demo. <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create a sample account</a> to see your own parcels.</p>
    </div>
</div>
@endsection
