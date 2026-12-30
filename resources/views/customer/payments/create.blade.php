@extends('layouts.app')

@section('title', 'Pay in test mode')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Test payment</span>
        <h1>Pay in test mode</h1>
        <p class="lead">This checkout is simulated. No real money moves. Do not enter real card or mobile money details.</p>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.parcels.show', $parcel) }}">← Back to parcel</a>
</div>

<div class="split">
    <section class="card" aria-labelledby="pay-heading">
        <h2 id="pay-heading">Choose how to pay</h2>
        <form method="POST" action="{{ route('customer.payments.store', $parcel) }}" data-payment-form>
            @csrf
            <fieldset>
                <legend>Payment method</legend>
                <div class="stack-sm">
                    <label class="check">
                        <input type="radio" name="method" value="mobile_money" @checked(old('method', 'mobile_money') === 'mobile_money')>
                        <span><strong>Mobile money</strong><br><span class="small muted">Test MTN MoMo, Telecel Cash or AT Money. No prompt is sent to a phone.</span></span>
                    </label>
                    <label class="check">
                        <input type="radio" name="method" value="card" @checked(old('method') === 'card')>
                        <span><strong>Card</strong><br><span class="small muted">Use test card details only. No card details are saved by this demo.</span></span>
                    </label>
                </div>
            </fieldset>

            <div data-method-panel="mobile_money" class="card card-flat card-tight mb-2">
                <h3>Test mobile money</h3>
                <div class="field-row">
                    <div class="field">
                        <label for="momo_network">Network</label>
                        <select id="momo_network" name="momo_network">
                            @foreach (['MTN MoMo', 'Telecel Cash', 'AT Money'] as $network)
                                <option value="{{ $network }}" @selected(old('momo_network') === $network)>{{ $network }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="momo_phone">Test phone number</label>
                        <input id="momo_phone" name="momo_phone" type="tel" inputmode="tel" value="{{ old('momo_phone', '024 000 0000') }}" maxlength="20">
                        <span class="field-hint">Any test number works. Nothing is sent to it.</span>
                    </div>
                </div>
            </div>

            <div data-method-panel="card" class="card card-flat card-tight mb-2">
                <h3>Test card</h3>
                <div class="field">
                    <label for="card_name">Name on test card</label>
                    <input id="card_name" name="card_name" type="text" value="{{ old('card_name') }}" maxlength="100" placeholder="TEST USER" autocomplete="off">
                </div>
                <div class="field">
                    <label for="card_number">Test card number</label>
                    <input id="card_number" name="card_number" type="text" inputmode="numeric" maxlength="19" placeholder="4242 4242 4242 4242" autocomplete="off">
                    <span class="field-hint">Use 16 digits, for example 4242 4242 4242 4242. This is a test number.</span>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="card_expiry">Test expiry (MM/YY)</label>
                        <input id="card_expiry" name="card_expiry" type="text" inputmode="numeric" maxlength="5" placeholder="12/30" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="card_cvc">Test CVC</label>
                        <input id="card_cvc" name="card_cvc" type="text" inputmode="numeric" maxlength="4" placeholder="123" autocomplete="off">
                    </div>
                </div>
                <p class="small muted mb-0">The demo checks the format and then forgets these details. They are not saved or logged.</p>
            </div>

            <button type="submit" class="btn btn-primary btn-large btn-block">Pay {{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }} in test mode</button>
            <p class="small muted mt-1 mb-0">You will get a receipt marked TEST / DEMO. The parcel balance will show as paid inside this demo only.</p>
        </form>
    </section>

    <aside class="card">
        <h2>Order summary</h2>
        <dl class="kv">
            <dt>Parcel</dt><dd class="mono">{{ $parcel->tracking_number }}</dd>
            <dt>Description</dt><dd>{{ $parcel->description }}</dd>
            <dt>Route</dt><dd>{{ $parcel->route->name }}</dd>
            <dt>Status</dt><dd>{{ $parcel->statusLabelText() }}</dd>
            <dt>Quoted amount</dt><dd>{{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</dd>
            <dt>Balance due</dt><dd>{{ \App\Support\Format::money($parcel->balance_due, $parcel->currency) }}</dd>
        </dl>
        <div class="flash flash-warn mt-2 mb-0"><div><strong>Test mode.</strong> No real payment provider is connected. This is sample data for an unofficial demo.</div></div>
    </aside>
</div>
@endsection
