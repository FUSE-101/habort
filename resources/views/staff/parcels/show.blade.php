@extends('layouts.app')

@section('title', 'Staff parcel ' . $parcel->tracking_number)

@section('content')
@php
    $statuses = \App\Models\Parcel::STATUSES;
    $next = $parcel->nextStatus();
@endphp

<div class="page-head">
    <div>
        <span class="eyebrow">Staff parcel desk</span>
        <h1 class="sr-only">Manage parcel {{ $parcel->tracking_number }}</h1>
        <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.dashboard') }}">← Staff desk</a>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('track.show', $parcel->tracking_number) }}">Open public tracking page</a>
</div>

<div class="parcel-hero mb-2">
    <div>
        <p class="tracking-big mono">{{ $parcel->tracking_number }}</p>
        <p class="mb-1">{{ $parcel->description }}</p>
        <div class="badge-list mb-1">
            <span class="badge badge-solid">{{ $parcel->statusLabelText() }}</span>
            @if ($parcel->is_delayed)<span class="badge badge-danger">Delayed</span>@endif
            @if ($parcel->payment_status === 'paid')<span class="badge badge-success">Paid (test)</span>@endif
            @if ($parcel->payment_status === 'unpaid')<span class="badge badge-warn">Unpaid {{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</span>@endif
            @if ($parcel->payment_status === 'consolidated')<span class="badge badge-neutral">Inside combined parcel</span>@endif
            @if ($parcel->is_consolidated)<span class="badge badge-neutral">Combined parcel</span>@endif
        </div>
        <p class="muted mb-1"><strong>Customer:</strong> {{ $parcel->customer->name }} · {{ $parcel->customer->email }} · {{ $parcel->customer->phone ?: 'no phone' }}</p>
        <p class="muted mb-1"><strong>Route:</strong> {{ $parcel->route->name }} · {{ $parcel->route->modeLabel() }}</p>
        @if ($parcel->preAlert)
            <p class="muted mb-1"><strong>Pre-alert:</strong> {{ $parcel->preAlert->shop }} · <span class="mono">{{ $parcel->preAlert->order_ref }}</span> · {{ $parcel->preAlert->item_description }}</p>
        @endif
        @if ($parcel->parent)
            <div class="flash flash-info mb-2"><div>This parcel is packed inside combined parcel <a class="strong mono" href="{{ route('staff.parcels.show', $parcel->parent) }}">{{ $parcel->parent->tracking_number }}</a>. Move that parcel forward, not this one.</div></div>
        @endif
        @if ($parcel->is_consolidated && $parcel->children->isNotEmpty())
            <p class="small mb-1"><strong>Parcels inside:</strong>
                @foreach ($parcel->children as $child)
                    <a class="badge badge-neutral mono" href="{{ route('staff.parcels.show', $child) }}">{{ $child->tracking_number }}</a>
                @endforeach
            </p>
        @endif
        @if ($parcel->consolidation && $parcel->is_consolidated)
            <p class="small muted mb-1">Consolidation request #{{ $parcel->consolidation->id }} · separate {{ \App\Support\Format::money($parcel->consolidation->separate_total, $parcel->currency) }} · combined {{ \App\Support\Format::money($parcel->consolidation->combined_total, $parcel->currency) }} · saving {{ \App\Support\Format::money($parcel->consolidation->estimated_saving, $parcel->currency) }}</p>
        @endif
    </div>
    <div class="text-center">
        <div class="qr-box" aria-hidden="true">{!! $qrSvg !!}</div>
        <p class="qr-caption">QR code for {{ $parcel->tracking_number }} · demo public link</p>
    </div>
</div>

@if ($parcel->isMergedChild())
    <div class="flash flash-warn"><div><strong>Child parcel:</strong> This parcel was packed into a combined parcel. You can still add delay notes or reminders, but status changes and proof of delivery belong to the combined parcel.</div></div>
@endif

@include('partials.status-steps', ['parcel' => $parcel, 'statuses' => $statuses])

<div class="split">
    <div class="stack">
        <section class="card" aria-labelledby="timeline-heading">
            <h2 id="timeline-heading">Timeline</h2>
            @include('partials.timeline', ['events' => $parcel->events, 'showCreator' => true])
        </section>

        <section class="card" aria-labelledby="photos-heading">
            <h2 id="photos-heading">Arrival photos</h2>
            @if ($parcel->photos->isEmpty())
                <p class="muted mb-0">No photo saved.</p>
            @else
                <div class="photo-grid">
                    @foreach ($parcel->photos as $photo)
                        <figure class="photo-card" style="margin:0;">
                            <img src="{{ route('files.photo', $photo) }}" alt="{{ ucfirst($photo->kind) }} photo of parcel {{ $parcel->tracking_number }}" loading="lazy" width="900" height="600">
                            <figcaption class="photo-caption">{{ ucfirst($photo->kind) }} photo · {{ \App\Support\Format::dateTime($photo->created_at) }}@if ($photo->original_name) · {{ $photo->original_name }}@endif</figcaption>
                        </figure>
                    @endforeach
                </div>
                <p class="small muted mt-1 mb-0">Photos are private. Served only to the owner, staff and admin.</p>
            @endif
        </section>

        <section class="card" aria-labelledby="parcel-facts-heading">
            <h2 id="parcel-facts-heading">Weight, size and money</h2>
            <dl class="kv">
                <dt>Real weight</dt><dd>{{ number_format((float) $parcel->actual_weight_kg, 2) }} kg</dd>
                @if ($parcel->length_cm)
                    <dt>Size</dt><dd>{{ rtrim(rtrim(number_format((float) $parcel->length_cm, 1), '0'), '.') }} × {{ rtrim(rtrim(number_format((float) $parcel->width_cm, 1), '0'), '.') }} × {{ rtrim(rtrim(number_format((float) $parcel->height_cm, 1), '0'), '.') }} cm</dd>
                @endif
                <dt>Volume</dt><dd>{{ number_format((float) $parcel->volume_cbm, 4) }} CBM</dd>
                <dt>Chargeable</dt><dd>{{ number_format((float) $parcel->chargeable_quantity, 3) }} {{ $parcel->pricing_basis === 'cbm' ? 'CBM' : 'kg' }}</dd>
                <dt>Quoted</dt><dd>{{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</dd>
                <dt>Balance due</dt><dd>{{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</dd>
                <dt>Received</dt><dd>{{ \App\Support\Format::dateTime($parcel->received_at) }}</dd>
                @if ($parcel->delivered_at)<dt>Delivered</dt><dd>{{ \App\Support\Format::dateTime($parcel->delivered_at) }}</dd>@endif
            </dl>

            @if ($parcel->payments->isNotEmpty())
                <hr>
                <h3>Test payments</h3>
                @foreach ($parcel->payments as $payment)
                    <div class="parcel-row">
                        <div>
                            <strong>{{ \App\Support\Format::money($payment->amount, $payment->currency) }}</strong> · {{ $payment->methodLabel() }}
                            <div class="small muted">{{ \App\Support\Format::dateTime($payment->paid_at) }} · ref <span class="mono">{{ $payment->provider_ref }}</span> · <span class="badge badge-warn">TEST / DEMO</span></div>
                        </div>
                        @if ($payment->receipt)<span class="small mono">{{ $payment->receipt->receipt_number }}</span>@endif
                    </div>
                @endforeach
            @endif
        </section>
    </div>

    <aside class="stack">
        <section class="card card-accent" aria-labelledby="status-heading">
            <h2 id="status-heading">Move the parcel forward</h2>
            @if ($parcel->status === 'delivered')
                <div class="flash flash-success mb-0"><div>This parcel is delivered. Its proof of delivery is saved below.</div></div>
            @elseif ($parcel->isMergedChild())
                <p class="small muted mb-0">This parcel is inside a combined parcel. Update the combined parcel instead.</p>
            @elseif ($next === 'delivered')
                <p class="mb-1">The next step is <strong>Delivered</strong>. A signature or one-time code is required.</p>
                <p class="small muted mb-0">Use the proof of delivery card below. It will move the parcel to Delivered and record the customer alert.</p>
            @elseif ($next)
                <p class="small muted">Steps move in order. Next step: <strong>{{ $statuses[$next] }}</strong> from <strong>{{ $parcel->statusLabelText() }}</strong>.</p>
                <form method="POST" action="{{ route('staff.parcels.status', $parcel) }}">
                    @csrf
                    <div class="field">
                        <label for="status_note">Note for the customer <span class="optional">(optional)</span></label>
                        <input id="status_note" name="note" type="text" maxlength="500" value="{{ old('note') }}" placeholder="For example: left the US warehouse on flight KQ-509">
                    </div>
                    <div class="field">
                        <label for="status_location">Location <span class="optional">(optional)</span></label>
                        <input id="status_location" name="location" type="text" maxlength="150" value="{{ old('location') }}" placeholder="{{ \App\Models\Parcel::EVENT_LOCATIONS[$next] }}">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Move to: {{ $statuses[$next] }}</button>
                </form>
            @endif
        </section>

        <section class="card" aria-labelledby="delay-heading">
            <h2 id="delay-heading">Delay</h2>
            @if ($parcel->status === 'delivered')
                <p class="small muted mb-0">A delivered parcel cannot be marked as delayed.</p>
            @elseif ($parcel->is_delayed)
                <div class="flash flash-error"><div><strong>Delayed:</strong> {{ $parcel->delay_reason }}</div></div>
                <form method="POST" action="{{ route('staff.parcels.delay', $parcel) }}">
                    @csrf
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-secondary btn-block">Clear the delay</button>
                </form>
                <p class="small muted mt-1 mb-0">Clearing adds a public timeline note and records a status alert with “delay cleared”.</p>
            @else
                <form method="POST" action="{{ route('staff.parcels.delay', $parcel) }}">
                    @csrf
                    <input type="hidden" name="action" value="set">
                    <div class="field">
                        <label for="delay_reason">Why is it delayed?</label>
                        <textarea id="delay_reason" name="delay_reason" maxlength="500" required placeholder="For example: customs inspection needs an extra invoice">{{ old('delay_reason') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-block">Report a delay</button>
                </form>
                <p class="small muted mt-1 mb-0">This adds a public timeline note and records a delay alert for the customer’s chosen channels.</p>
            @endif
        </section>

        <section class="card" aria-labelledby="reminder-heading">
            <h2 id="reminder-heading">Send a reminder</h2>
            @if ((float) $parcel->balance_due > 0 && $parcel->payment_status === 'unpaid')
                <form method="POST" action="{{ route('staff.parcels.reminder', $parcel) }}" class="mb-2">
                    @csrf
                    <input type="hidden" name="type" value="unpaid">
                    <button type="submit" class="btn btn-secondary btn-block">Unpaid balance reminder</button>
                </form>
            @else
                <p class="small muted">No unpaid balance to remind about.</p>
            @endif
            @if ($parcel->status !== 'delivered')
                <form method="POST" action="{{ route('staff.parcels.reminder', $parcel) }}">
                    @csrf
                    <input type="hidden" name="type" value="pickup">
                    <button type="submit" class="btn btn-secondary btn-block">Pickup reminder</button>
                </form>
            @endif
            <p class="small muted mt-1 mb-0">Reminders use the customer’s chosen channels. SMS, WhatsApp and email are recorded as simulated only.</p>
        </section>

        <section class="card {{ $parcel->proof ? 'card-success' : 'card-warn' }}" aria-labelledby="proof-heading">
            <h2 id="proof-heading">Proof of delivery</h2>

            @if ($parcel->proof)
                <dl class="kv">
                    <dt>Method</dt><dd>{{ $parcel->proof->methodLabel() }}</dd>
                    <dt>Received by</dt><dd>{{ $parcel->proof->recipient_name }}</dd>
                    <dt>Verified by</dt><dd>{{ $parcel->proof->verifier?->name ?? 'Staff' }}</dd>
                    <dt>Delivered</dt><dd>{{ \App\Support\Format::dateTime($parcel->proof->delivered_at) }}</dd>
                </dl>
                @if ($parcel->proof->signature_path)
                    <img class="signature-img mt-1" src="{{ route('files.signature', $parcel->proof) }}" alt="Signature of {{ $parcel->proof->recipient_name }}" loading="lazy">
                @elseif ($parcel->proof->signature_text)
                    <p class="small muted mt-1 mb-0">Typed signature: <strong>{{ $parcel->proof->signature_text }}</strong></p>
                @else
                    <p class="small muted mt-1 mb-0">One-time code checked. The code is stored only as a hash.</p>
                @endif
            @elseif ($parcel->status !== 'out_for_delivery' || $parcel->isMergedChild())
                <p class="small muted mb-0">Proof of delivery opens when the parcel is at “Out for delivery” and not yet delivered. For a combined parcel, use the combined tracking number.</p>
            @else
                <p class="small muted">Two ways to finish delivery. Either one marks the parcel as Delivered and records the customer alert.</p>

                <h3>Way 1: one-time code</h3>
                @if ($hasActiveCode)
                    <div class="flash flash-info"><div>A code is active until <strong>{{ \App\Support\Format::time($parcel->delivery_otp_expires_at) }}</strong>. Ask the customer for it. A new code replaces it.</div></div>
                @else
                    <p class="small muted">No active code. The customer can make one in their account, or you can make a demo code here.</p>
                @endif

                <form method="POST" action="{{ route('staff.parcels.delivery-code', $parcel) }}" class="mb-2">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-block">Generate demo delivery code</button>
                </form>
                <p class="small muted">The code shows once at the top of the page after you press the button.</p>

                <form method="POST" action="{{ route('staff.parcels.verify-code', $parcel) }}">
                    @csrf
                    <div class="field">
                        <label for="delivery_code">Six-digit code from the customer</label>
                        <input id="delivery_code" name="delivery_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000">
                    </div>
                    <div class="field">
                        <label for="otp_recipient_name">Who received the parcel?</label>
                        <input id="otp_recipient_name" name="recipient_name" type="text" maxlength="100" required placeholder="Full name of the person who took it">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Check code and mark delivered</button>
                </form>

                <hr>

                <h3>Way 2: signature</h3>
                <form method="POST" action="{{ route('staff.parcels.signature', $parcel) }}">
                    @csrf
                    <div class="field">
                        <label for="sig_recipient_name">Who received the parcel?</label>
                        <input id="sig_recipient_name" name="recipient_name" type="text" maxlength="100" required placeholder="Full name of the person who signed">
                    </div>
                    <div class="field">
                        <span class="label" id="sig-pad-label">Draw the signature</span>
                        <div class="signature-wrap">
                            <canvas class="signature-canvas" width="640" height="170" data-signature-canvas aria-labelledby="sig-pad-label" role="img">Signature drawing area. If you cannot draw, type the name below.</canvas>
                        </div>
                        <input type="hidden" name="signature_data" data-signature-input value="">
                        <div class="signature-actions">
                            <button type="button" class="btn btn-secondary btn-small btn-auto" data-signature-clear>Clear drawing</button>
                            <span class="small muted">Use a finger, pen or mouse. If you cannot draw, type the recipient’s full name below instead.</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="signature_text">Or type the recipient’s full name as the signature</label>
                        <input id="signature_text" name="signature_text" type="text" maxlength="120" placeholder="Typed signature fallback">
                        <span class="field-hint">If a drawing is present, staff should use the drawing. Otherwise the typed name is saved as the signature.</span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save signature and mark delivered</button>
                </form>
            @endif
        </section>
    </aside>
</div>
@endsection
