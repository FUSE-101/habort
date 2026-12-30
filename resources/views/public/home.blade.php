@extends('layouts.app')

@section('title', 'Parcels from the US to Ghana')

@section('content')
<section class="home-hero" aria-labelledby="home-heading">
    <div class="hero-v2">
        <div class="hero-v2-copy">
            <span class="eyebrow-pill"><span class="pulse-dot" aria-hidden="true"></span> US to Ghana · Air &amp; sea shipping</span>
            <h1 id="home-heading" class="hero-rotator" data-hero-rotator>
                <span class="hero-phrase is-active">Shop the US. <span class="hl">We bring it home</span> to Ghana.</span>
                <span class="hero-phrase" aria-hidden="true">Buy from any store. <span class="hl">We ship it safely</span> to Ghana.</span>
                <span class="hero-phrase" aria-hidden="true">Send gifts and goods. <span class="hl">We take care of every step</span>.</span>
                <span class="hero-phrase" aria-hidden="true">One parcel or many. <span class="hl">We deliver them</span> to your door.</span>
            </h1>
            <p class="lead">From checkout to your front door, we receive, pack, ship and track every parcel. Clear prices in GHS and updates you can follow at every step.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-large" href="{{ route('quote.show') }}">Get a shipping estimate</a>
                <a class="btn btn-secondary btn-large" href="{{ route('track.form') }}">Track your parcel <span aria-hidden="true">→</span></a>
            </div>
            <div class="hero-proof">
                <div><strong>5 days</strong><span>Air freight, sample</span></div>
                <div><strong>From GHS 350</strong><span>Sea freight, sample</span></div>
                <div><strong>7 updates</strong><span>From warehouse to door</span></div>
            </div>
        </div>

        <div class="hero-visual">
            <figure class="hero-photo">
                <img src="{{ asset('images/hero-delivery.jpg') }}" alt="A delivery courier hands a parcel to a smiling customer at her door in Ghana" width="1392" height="752" fetchpriority="high">
            </figure>
            <div class="hero-float float-delivered">
                <span class="float-icon float-icon-success" aria-hidden="true">✓</span>
                <span><small>HB-100006 · Sample parcel</small><strong>Delivered to Ama in Accra</strong></span>
            </div>
            @if ($nextSailing)
                <div class="hero-float float-sailing">
                    <span class="float-icon" aria-hidden="true">SEA</span>
                    <span><small>Next sea sailing</small><strong>{{ \App\Support\Format::date($nextSailing->departure_at) }} · {{ $nextSailing->vessel }}</strong></span>
                </div>
            @endif
        </div>
    </div>

    <div class="trust-row" aria-label="Demo highlights">
        <div class="trust-pill">
            <span class="trust-icon" aria-hidden="true">GHS</span>
            <span><strong>Clear prices</strong><span>Air and sea rates with the working shown</span></span>
        </div>
        <div class="trust-pill">
            <span class="trust-icon" aria-hidden="true">7</span>
            <span><strong>Step-by-step tracking</strong><span>QR code and timeline for every parcel</span></span>
        </div>
        <div class="trust-pill">
            <span class="trust-icon" aria-hidden="true">IMG</span>
            <span><strong>Arrival photos</strong><span>See your parcel at the US warehouse</span></span>
        </div>
        <div class="trust-pill">
            <span class="trust-icon" aria-hidden="true">✓</span>
            <span><strong>Safe handover</strong><span>Signature or one-time code on delivery</span></span>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="services-heading">
    <div class="section-head">
        <div>
            <span class="eyebrow">What we do</span>
            <h2 id="services-heading">Shipping that fits your life</h2>
            <p>Choose speed for urgent gifts, value for heavy loads, or combine parcels to save.</p>
        </div>
        <a class="btn btn-secondary btn-auto" href="{{ route('services') }}">Explore all services <span aria-hidden="true">→</span></a>
    </div>
    <div class="service-grid">
        @foreach (array_slice($services, 0, 4) as $service)
            <article class="service-photo-card">
                <div class="service-photo">
                    <img src="{{ asset($service['image']) }}" alt="{{ $service['name'] }} illustration" width="1248" height="832" loading="lazy">
                    <span class="service-tag">{{ $service['tag'] }}</span>
                </div>
                <div class="service-body">
                    <h3>{{ $service['name'] }}</h3>
                    <p>{{ $service['blurb'] }}</p>
                    <a class="service-link" href="{{ route('quote.show') }}">Get an estimate <span aria-hidden="true">→</span></a>
                </div>
            </article>
        @endforeach
    </div>
</section>

<section class="section" aria-labelledby="how-heading">
    <div class="feature-split">
        <figure class="feature-photo">
            <img src="{{ asset('images/parcel-sneakers.jpg') }}" alt="An open shipping box packed with sneakers and a backpack" width="1248" height="832" loading="lazy">
        </figure>
        <div class="feature-copy">
            <span class="eyebrow">How it works</span>
            <h2 id="how-heading">From a US checkout to your door in Ghana</h2>
            <p class="muted">Four simple steps. No guesswork, no surprise fees.</p>
            <ol class="steps-modern">
                <li class="step-modern">
                    <span class="step-num" aria-hidden="true">1</span>
                    <span><strong>Get a price in seconds</strong><span>Enter weight and size. We show the chargeable weight or volume and the rate.</span></span>
                </li>
                <li class="step-modern">
                    <span class="step-num" aria-hidden="true">2</span>
                    <span><strong>Register a pre-alert</strong><span>Tell us what you bought and when it reaches our US warehouse.</span></span>
                </li>
                <li class="step-modern">
                    <span class="step-num" aria-hidden="true">3</span>
                    <span><strong>We receive and pack it</strong><span>We add a photo, a tracking number and a QR code. You choose how we alert you.</span></span>
                </li>
                <li class="step-modern">
                    <span class="step-num" aria-hidden="true">4</span>
                    <span><strong>Track, pay and receive</strong><span>Follow each step, pay in test mode, and sign or use a code on delivery.</span></span>
                </li>
            </ol>
            <a class="btn btn-primary btn-auto" href="{{ route('quote.show') }}">Calculate my shipping</a>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="gallery-heading">
    <div class="section-head">
        <div>
            <span class="eyebrow">Packed with care</span>
            <h2 id="gallery-heading">Every parcel gets a photo and a story</h2>
            <p>Sample arrival photos like the ones staff upload at the US warehouse.</p>
        </div>
        <span class="badge badge-neutral">Sample images · demo data</span>
    </div>
    <div class="gallery-grid">
        <figure class="gallery-card">
            <img src="{{ asset('images/parcel-sneakers.jpg') }}" alt="Sample arrival photo of an open box with white sneakers and a backpack" width="1248" height="832" loading="lazy">
            <figcaption><span>HB-100001</span><strong>Sneakers &amp; backpack</strong></figcaption>
        </figure>
        <figure class="gallery-card">
            <img src="{{ asset('images/parcel-clothes.jpg') }}" alt="Sample arrival photo of an open box with folded jeans" width="1248" height="832" loading="lazy">
            <figcaption><span>HB-100003</span><strong>Jeans &amp; jacket</strong></figcaption>
        </figure>
        <figure class="gallery-card">
            <img src="{{ asset('images/parcel-electronics.jpg') }}" alt="Sample arrival photo of an open box with headphones, a watch and cables" width="1248" height="832" loading="lazy">
            <figcaption><span>HB-100004</span><strong>Headphones &amp; watch</strong></figcaption>
        </figure>
    </div>
</section>

<section class="section" aria-label="Tracking and sailing">
    <div class="home-bento">
        <section class="track-showcase">
            <span class="eyebrow">Live tracking</span>
            <h2>Know where your parcel is, every step.</h2>
            <p class="muted">Enter a tracking number to see the seven-step journey, delays and delivery updates.</p>
            <form class="track-quick" method="GET" action="{{ route('track.form') }}">
                <label class="sr-only" for="home-track">Tracking number</label>
                <input id="home-track" name="number" type="text" placeholder="e.g. HB-100001" autocomplete="off" autocapitalize="characters" spellcheck="false">
                <button type="submit" class="btn btn-primary">Track parcel</button>
            </form>
            <div class="mini-track" aria-hidden="true">
                <div class="mini-track-row done"><span class="mini-dot">✓</span><span><strong>Received at US warehouse</strong><small>Photo added · parcel weighed</small></span></div>
                <div class="mini-track-row done"><span class="mini-dot">✓</span><span><strong>Packed for departure</strong><small>Combined with another parcel</small></span></div>
                <div class="mini-track-row current"><span class="mini-dot">3</span><span><strong>Departed US</strong><small>On the way to Ghana</small></span></div>
                <div class="mini-track-row"><span class="mini-dot">4</span><span><strong>Arrived in Ghana</strong><small>Customs · out for delivery · delivered</small></span></div>
            </div>
            <p class="small muted mb-0">Try <a class="strong mono" href="{{ route('track.show', 'HB-100001') }}">HB-100001</a>, <a class="strong mono" href="{{ route('track.show', 'HB-100004') }}">HB-100004</a> or <a class="strong mono" href="{{ route('track.show', 'HB-100005') }}">HB-100005</a>. All parcels are sample data.</p>
        </section>

        <div class="stack">
            @include('partials.next-sailing', ['nextSailing' => $nextSailing])
            <div class="card estimate-card">
                <div>
                    <span class="eyebrow">No surprises</span>
                    <h3>Know the cost before you ship</h3>
                    <p class="small muted mb-0">The calculator shows real weight, size-based weight and any minimum charge. Prices are sample GHS rates.</p>
                </div>
                <a class="btn btn-dark btn-auto" href="{{ route('quote.show') }}">Open calculator</a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="cta-banner">
        <div>
            <span class="eyebrow eyebrow-light">Start your first shipment</span>
            <h2>Ready to send something from the US?</h2>
            <p>Create a free demo account, add a pre-alert, and follow your parcel from warehouse to door.</p>
            <div class="row">
                <a class="btn btn-primary btn-large btn-auto" href="{{ route('register') }}">Create an account</a>
                <a class="btn btn-secondary btn-large btn-auto cta-ghost" href="{{ route('services') }}">See how it works</a>
            </div>
        </div>
        <figure class="cta-photo">
            <img src="{{ asset('images/service-door.jpg') }}" alt="A courier delivers a parcel to a happy family at home" width="1248" height="832" loading="lazy">
        </figure>
    </div>
</section>
@endsection
