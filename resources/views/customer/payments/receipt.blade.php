@extends('layouts.app')

@section('title', 'Receipt ' . $receipt->receipt_number)

@section('content')
@php $payment = $receipt->payment; @endphp
<div class="narrow">
    <div class="page-head no-print">
        <div>
            <span class="eyebrow">Receipt</span>
            <h1>Payment receipt</h1>
        </div>
        <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.payments.index') }}">← All payments</a>
    </div>

    <div class="card card-accent" id="receipt">
        <div class="row row-between">
            <div>
                <strong style="font-size:1.15rem;">{{ config('hobort.company') }}</strong>
                <p class="small muted mb-0">Unofficial demo · not a real company receipt</p>
            </div>
            <span class="badge badge-warn" style="font-size:0.9rem;">TEST / DEMO</span>
        </div>

        <hr>

        <h2>Receipt {{ $receipt->receipt_number }}</h2>
        <p class="muted">Issued {{ \App\Support\Format::dateTime($receipt->issued_at) }}</p>

        <dl class="kv">
            <dt>Paid by</dt><dd>{{ $payment->customer->name }}</dd>
            <dt>Email</dt><dd>{{ $payment->customer->email }}</dd>
            <dt>Parcel</dt><dd class="mono">{{ $payment->parcel->tracking_number }}</dd>
            <dt>Description</dt><dd>{{ $payment->parcel->description }}</dd>
            <dt>Route</dt><dd>{{ $payment->parcel->route->name }}</dd>
            <dt>Payment method</dt><dd>{{ $payment->methodLabel() }} (test)</dd>
            <dt>Provider reference</dt><dd class="mono">{{ $payment->provider_ref }}</dd>
            <dt>Paid on</dt><dd>{{ \App\Support\Format::dateTime($payment->paid_at) }}</dd>
            <dt>Parcel balance after payment</dt><dd>{{ \App\Support\Format::money($payment->parcel->balance_due, $payment->currency) }}</dd>
        </dl>

        <hr>

        <div class="row row-between">
            <div>
                <span class="eyebrow">Amount paid</span>
                <p style="font-size:2rem;font-weight:900;line-height:1.1;margin:0;">{{ \App\Support\Format::money($receipt->amount, $receipt->currency) }}</p>
            </div>
            <span class="badge badge-success">Paid in test mode</span>
        </div>

        <div class="flash flash-warn mt-2 mb-0">
            <div>
                <strong>TEST PAYMENT — NO REAL MONEY MOVED.</strong><br>
                <span class="small">This receipt is sample data for an unofficial concept demo. It is not proof of purchase and not a tax document. No card or mobile money details are stored.</span>
            </div>
        </div>
    </div>

    <div class="row mt-2 no-print">
        <button type="button" class="btn btn-primary btn-auto" onclick="window.print()">Print this receipt</button>
        <a class="btn btn-secondary btn-auto" href="{{ route('customer.parcels.show', $payment->parcel) }}">Back to parcel</a>
    </div>
</div>
@endsection
