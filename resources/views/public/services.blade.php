@extends('layouts.app')

@section('title', 'Services')

@section('content')
<section class="services-hero">
    <div class="page-head-modern">
        <span class="eyebrow-pill"><span class="pulse-dot" aria-hidden="true"></span> Services · US to Ghana</span>
        <h1>Choose how your parcel travels.</h1>
        <p class="lead">Air for speed. Sea for value. Consolidation to save. Every option includes tracking, arrival photos and a clear price in GHS.</p>
        <div class="row">
            <a class="btn btn-primary btn-large btn-auto" href="{{ route('quote.show') }}">Get a shipping estimate</a>
            <a class="btn btn-secondary btn-large btn-auto" href="{{ route('track.form') }}">Track a parcel</a>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="all-services-heading">
    <div class="section-head">
        <div>
            <span class="eyebrow">Our services</span>
            <h2 id="all-services-heading">More ways we help</h2>
            <p>These are sample service descriptions for an unofficial demo. They are not offers from Hobort Shipping.</p>
        </div>
    </div>
    <div class="service-grid">
        @foreach ($services as $service)
            <article class="service-photo-card">
                <div class="service-photo">
                    <img src="{{ asset($service['image']) }}" alt="{{ $service['name'] }} illustration" width="1248" height="832" loading="lazy">
                    <span class="service-tag">{{ $service['tag'] }}</span>
                </div>
                <div class="service-body">
                    <h3>{{ $service['name'] }}</h3>
                    <p>{{ $service['blurb'] }}</p>
                    @if ($service['tag'] === 'AIR' || $service['tag'] === 'SEA')
                        <a class="service-link" href="{{ route('quote.show') }}">Get an estimate <span aria-hidden="true">→</span></a>
                    @elseif ($service['tag'] === 'COMBINE')
                        <a class="service-link" href="{{ route('login') }}">Sign in to combine parcels <span aria-hidden="true">→</span></a>
                    @else
                        <a class="service-link" href="{{ route('support.show') }}">Ask support <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</section>

<section class="section">
    <div class="split">
        <div class="card card-feature-soft">
            <span class="eyebrow">Not sure what it costs?</span>
            <h2>See the working, not just the number.</h2>
            <p class="muted">The quote calculator shows the billable weight or volume, the rate we used, and any minimum charge. No hidden fees.</p>
            <a class="btn btn-primary btn-auto" href="{{ route('quote.show') }}">Open the quote calculator</a>
        </div>
        @include('partials.next-sailing', ['nextSailing' => $nextSailing])
    </div>
</section>
@endsection
