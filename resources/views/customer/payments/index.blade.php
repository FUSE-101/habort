@extends('layouts.app')

@section('title', 'Payments and receipts')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Payments</span>
        <h1>Payments and receipts</h1>
        <p class="lead">All payments in this demo are test payments. No real money moves. Every receipt is marked TEST / DEMO.</p>
    </div>
</div>

@if ($payments->isEmpty())
    <div class="card">
        <h2>No payments yet</h2>
        <p class="muted">Open an unpaid parcel and choose “Pay in test mode” to try mobile money or card.</p>
        <a class="btn btn-primary btn-auto" href="{{ route('customer.parcels.index') }}">Go to my parcels</a>
    </div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Parcel</th>
                    <th scope="col">Method</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Mode</th>
                    <th scope="col">Receipt</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ \App\Support\Format::dateTime($payment->paid_at) }}</td>
                        <td><a class="mono strong" href="{{ route('customer.parcels.show', $payment->parcel) }}">{{ $payment->parcel->tracking_number }}</a></td>
                        <td>{{ $payment->methodLabel() }}</td>
                        <td class="nowrap">{{ \App\Support\Format::money($payment->amount, $payment->currency) }}</td>
                        <td><span class="badge badge-warn">TEST / DEMO</span></td>
                        <td>@if ($payment->receipt)<a href="{{ route('customer.receipts.show', $payment->receipt) }}">View receipt {{ $payment->receipt->receipt_number }}</a>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $payments->links('partials.pagination') }}
@endif
@endsection
