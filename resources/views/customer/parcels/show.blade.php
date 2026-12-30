@extends('layouts.app')

@section('title', 'Parcel ' . $parcel->tracking_number)

@section('content')
@php $statuses = \App\Models\Parcel::STATUSES; @endphp

<div class="page-head">
    <div>
        <span class="eyebrow">Parcel details</span>
        <h1 class="sr-only">Parcel {{ $parcel->tracking_number }}</h1>
        <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.parcels.index') }}">← All parcels</a>
    </div>
</div>

<div class="parcel-hero mb-2">
    <div>
        <p class="tracking-big mono">{{ $parcel->tracking_number }}</p>
        <p class="mb-1">{{ $parcel->description }}</p>
        <div class="badge-list mb-1">
            <span class="badge badge-solid">{{ $parcel->statusLabelText() }}</span>
            @if ($parcel->is_delayed)<span class="badge badge-danger">Delayed</span>@endif
            @if ($parcel->payment_status === 'paid')<span class="badge badge-success">Paid</span>@endif
            @if ($parcel->payment_status === 'unpaid' && (float) $parcel->balance_due > 0)<span class="badge badge-warn">Unpaid {{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</span>@endif
            @if ($parcel->payment_status === 'consolidated')<span class="badge badge-neutral">Included in combined parcel</span>@endif
            @if ($parcel->is_consolidated)<span class="badge badge-neutral">Combined parcel</span>@endif
        </div>
        <p class="muted mb-1">{{ $parcel->route->name }} · {{ $parcel->route->origin }} to {{ $parcel->route->destination }}</p>

        @if ($parcel->is_delayed)
            <div class="flash flash-error mb-2"><div><strong>Delay:</strong> {{ $parcel->delay_reason ?: 'A new time is being confirmed.' }}</div></div>
        @endif

        @if ($parcel->parent)
            <div class="flash flash-info mb-2"><div>This parcel is packed inside combined parcel <a class="strong mono" href="{{ route('customer.parcels.show', $parcel->parent) }}">{{ $parcel->parent->tracking_number }}</a>. Track and pay for that parcel.</div></div>
        @endif

        @if ($parcel->is_consolidated && $parcel->children->isNotEmpty())
            <div class="card card-flat card-tight mb-2">
                <h3>Parcels in this combined parcel</h3>
                <div class="badge-list">
                    @foreach ($parcel->children as $child)
                        <a class="badge badge-neutral mono" href="{{ route('customer.parcels.show', $child) }}">{{ $child->tracking_number }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row">
            @if ($parcel->payment_status === 'unpaid' && (float) $parcel->balance_due > 0 && ! $parcel->isMergedChild())
                <a class="btn btn-primary btn-auto" href="{{ route('customer.payments.create', $parcel) }}">Pay {{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }} in test mode</a>
            @endif
            @if ($parcel->status === 'out_for_delivery' && ! $parcel->proof && ! $parcel->isMergedChild())
                <form method="POST" action="{{ route('customer.parcels.delivery-code', $parcel) }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-auto">Get demo delivery code</button>
                </form>
            @endif
            <a class="btn btn-secondary btn-auto" href="{{ route('support.show') }}">Ask support</a>
        </div>
    </div>
    <div class="text-center">
        <div class="qr-box" aria-hidden="true">{!! $qrSvg !!}</div>
        <p class="qr-caption">QR code for public tracking</p>
        <a class="btn btn-secondary btn-small btn-auto no-print" href="{{ route('track.show', $parcel->tracking_number) }}">Open public tracking page</a>
    </div>
</div>

@include('partials.status-steps', ['parcel' => $parcel, 'statuses' => $statuses])

@if ($parcel->status === 'out_for_delivery' && ! $parcel->proof && ! $parcel->isMergedChild())
    <div class="card card-warn mb-2">
        <h2>Handover code for delivery</h2>
        @if ($activeCode)
            <p class="mb-1">A delivery code is active until <strong>{{ \App\Support\Format::time($parcel->delivery_otp_expires_at) }}</strong>. If you did not keep it or it expired, make a new one. A new code replaces the old code.</p>
        @else
            <p class="mb-1">When the rider arrives, make a six-digit code and give it to the rider. The rider enters it to complete delivery. You can also use a signature instead.</p>
        @endif
        <form method="POST" action="{{ route('customer.parcels.delivery-code', $parcel) }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-primary btn-auto">{{ $activeCode ? 'Make a new demo code' : 'Make a demo delivery code' }}</button>
        </form>
        <p class="small muted mt-1 mb-0">Demo only: the code shows once at the top of the next page. In a real app we send it by SMS or WhatsApp. It expires after 30 minutes and works once.</p>
    </div>
@endif

<div class="split">
    <div class="stack">
        <section class="card" aria-labelledby="timeline-heading">
            <h2 id="timeline-heading">Timeline</h2>
            @include('partials.timeline', ['events' => $parcel->events, 'showCreator' => true])
        </section>

        <section class="card" aria-labelledby="photos-heading">
            <h2 id="photos-heading">Parcel photos</h2>
            @if ($parcel->photos->isEmpty())
                <p class="muted mb-0">No photo has been added yet.</p>
            @else
                <div class="photo-grid">
                    @foreach ($parcel->photos as $photo)
                        <figure class="photo-card" style="margin:0;">
                            <img src="{{ route('files.photo', $photo) }}" alt="Sample {{ $photo->kind }} photo of parcel {{ $parcel->tracking_number }}" loading="lazy" width="900" height="600">
                            <figcaption class="photo-caption">{{ ucfirst($photo->kind) }} photo · {{ \App\Support\Format::dateTime($photo->created_at) }} · demo image</figcaption>
                        </figure>
                    @endforeach
                </div>
                <p class="small muted mt-1 mb-0">Photos are private. Only you, staff and the demo admin can open them. The public tracking page does not show them.</p>
            @endif
        </section>
    </div>

    <aside class="stack">
        <section class="card" aria-labelledby="details-heading">
            <h2 id="details-heading">Parcel details</h2>
            <dl class="kv">
                <dt>Freight</dt><dd>{{ $parcel->route->modeLabel() }}</dd>
                <dt>Route</dt><dd>{{ $parcel->route->name }}</dd>
                <dt>Received</dt><dd>{{ \App\Support\Format::dateTime($parcel->received_at) }}</dd>
                @if ($parcel->preAlert)<dt>Pre-alert</dt><dd>{{ $parcel->preAlert->shop }} · {{ $parcel->preAlert->order_ref }}</dd>@endif
                <dt>Real weight</dt><dd>{{ number_format((float) $parcel->actual_weight_kg, 2) }} kg</dd>
                @if ($parcel->length_cm)
                    <dt>Size</dt><dd>{{ rtrim(rtrim(number_format((float) $parcel->length_cm, 1), '0'), '.') }} × {{ rtrim(rtrim(number_format((float) $parcel->width_cm, 1), '0'), '.') }} × {{ rtrim(rtrim(number_format((float) $parcel->height_cm, 1), '0'), '.') }} cm</dd>
                @endif
                <dt>Volume</dt><dd>{{ number_format((float) $parcel->volume_cbm, 4) }} CBM</dd>
                <dt>Chargeable</dt><dd>{{ number_format((float) $parcel->chargeable_quantity, 3) }} {{ $parcel->pricing_basis === 'cbm' ? 'CBM' : 'kg' }}</dd>
                <dt>Quoted amount</dt><dd>{{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</dd>
                @if ($parcel->is_consolidated && $parcel->consolidation)
                    <dt>Separate cost</dt><dd>{{ \App\Support\Format::money($parcel->consolidation->separate_total, $parcel->currency) }}</dd>
                    <dt>Estimated saving</dt><dd>{{ \App\Support\Format::money($parcel->consolidation->estimated_saving, $parcel->currency) }}</dd>
                @endif
                @if ($parcel->delivered_at)<dt>Delivered</dt><dd>{{ \App\Support\Format::dateTime($parcel->delivered_at) }}</dd>@endif
            </dl>
        </section>

        @if ($parcel->payment_status === 'unpaid' && (float) $parcel->balance_due > 0)
            <section class="card card-warn">
                <h2>Balance due</h2>
                <p style="font-size:1.6rem;font-weight:900;margin-bottom:0.3rem;">{{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</p>
                <p class="small muted">Test mode only. No real money moves. Cards and mobile money are simulated.</p>
                @if (! $parcel->isMergedChild())
                    <a class="btn btn-primary btn-block" href="{{ route('customer.payments.create', $parcel) }}">Pay now in test mode</a>
                @endif
            </section>
        @endif

        @if ($parcel->proof)
            <section class="card card-success" aria-labelledby="proof-heading">
                <h2 id="proof-heading">Proof of delivery</h2>
                <dl class="kv">
                    <dt>Method</dt><dd>{{ $parcel->proof->methodLabel() }}</dd>
                    <dt>Received by</dt><dd>{{ $parcel->proof->recipient_name }}</dd>
                    <dt>Delivered</dt><dd>{{ \App\Support\Format::dateTime($parcel->proof->delivered_at) }}</dd>
                </dl>
                @if ($parcel->proof->signature_path)
                    <img class="signature-img mt-1" src="{{ route('files.signature', $parcel->proof) }}" alt="Signature of {{ $parcel->proof->recipient_name }} for parcel {{ $parcel->tracking_number }}" loading="lazy">
                    <p class="small muted mt-1 mb-0">Demo signature image. Private to you and staff.</p>
                @elseif ($parcel->proof->signature_text)
                    <p class="small muted mt-1 mb-0">Typed signature: <strong>{{ $parcel->proof->signature_text }}</strong></p>
                @else
                    <p class="small muted mt-1 mb-0">The customer's one-time code was checked by staff. The code itself is not stored.</p>
                @endif
            </section>
        @endif

        @if ($parcel->payments->isNotEmpty())
            <section class="card" aria-labelledby="payments-heading">
                <h2 id="payments-heading">Payments and receipts</h2>
                @foreach ($parcel->payments as $payment)
                    <div class="parcel-row">
                        <div>
                            <strong>{{ \App\Support\Format::money($payment->amount, $payment->currency) }}</strong>
                            <div class="small muted">{{ $payment->methodLabel() }} · {{ \App\Support\Format::dateTime($payment->paid_at) }}</div>
                            <span class="badge badge-warn mt-1">TEST / DEMO</span>
                        </div>
                        @if ($payment->receipt)
                            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.receipts.show', $payment->receipt) }}">View receipt</a>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif
    </aside>
</div>
@endsection
