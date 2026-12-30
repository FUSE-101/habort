@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Admin · Reports</span>
        <h1>Reports</h1>
        <p class="lead">These numbers come from the demo database. Revenue is simulated test money only. Combined child parcels are counted under their combined parcel.</p>
    </div>
    <a class="btn btn-primary btn-auto" href="{{ route('admin.reports.parcels') }}">Download parcels CSV</a>
</div>

<div class="stats mb-3">
    <div class="stat"><div class="stat-label">Test revenue</div><div class="stat-value" style="font-size:1.2rem;">{{ \App\Support\Format::money($testRevenue) }}</div><div class="stat-note">{{ $testPayments }} test {{ Str::plural('payment', $testPayments) }} · not real money</div></div>
    <div class="stat"><div class="stat-label">Outstanding balance</div><div class="stat-value" style="font-size:1.2rem;">{{ \App\Support\Format::money($outstanding) }}</div><div class="stat-note">{{ $unpaidCount }} unpaid {{ Str::plural('parcel', $unpaidCount) }}</div></div>
    <div class="stat"><div class="stat-label">Active delays</div><div class="stat-value">{{ $delayedCount }}</div><div class="stat-note">Not delivered</div></div>
    <div class="stat"><div class="stat-label">Combined parcels packed</div><div class="stat-value">{{ $packedConsolidations }}</div><div class="stat-note">Customer saving {{ \App\Support\Format::money($savings) }}</div></div>
</div>

<div class="split split-even">
    <section class="card" aria-labelledby="status-report-heading">
        <h2 id="status-report-heading">Parcels by status</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th scope="col">Status</th><th scope="col">Parcels</th></tr></thead>
                <tbody>
                    @foreach (\App\Models\Parcel::STATUSES as $key => $label)
                        <tr><td>{{ $label }}</td><td class="strong">{{ $statusCounts->get($key, 0) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-labelledby="route-report-heading">
        <h2 id="route-report-heading">Parcels and quoted value by route</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th scope="col">Route</th><th scope="col">Parcels</th><th scope="col">Quoted total</th></tr></thead>
                <tbody>
                    @forelse ($routeVolume as $row)
                        <tr><td>{{ $row->route_name }}</td><td>{{ $row->parcels_count }}</td><td class="nowrap">{{ \App\Support\Format::money($row->quoted_total) }}</td></tr>
                    @empty
                        <tr><td colspan="3">No parcels yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="split split-even mt-3">
    <section class="card" aria-labelledby="delivery-report-heading">
        <h2 id="delivery-report-heading">Alert delivery log by channel</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th scope="col">Channel</th><th scope="col">Result</th><th scope="col">Count</th></tr></thead>
                <tbody>
                    @forelse ($deliveryCounts as $row)
                        <tr>
                            <td>{{ config('hobort.channels.'.$row->channel, ucfirst($row->channel)) }}</td>
                            <td>{{ $row->status === 'simulated' ? 'Simulated only' : ($row->status === 'delivered' ? 'Shown in app' : ucfirst($row->status)) }}</td>
                            <td>{{ $row->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No alerts recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="small muted mt-1 mb-0">In-app means the alert was shown in the customer’s alert list. Simulated means the message was logged but not sent. Skipped means no phone number was available.</p>
    </section>

    <section class="card" aria-labelledby="recent-delivery-heading">
        <h2 id="recent-delivery-heading">Latest alert attempts</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th scope="col">When</th><th scope="col">Customer</th><th scope="col">Parcel</th><th scope="col">Channel</th><th scope="col">Result</th></tr></thead>
                <tbody>
                    @forelse ($recentDeliveries as $delivery)
                        <tr>
                            <td class="nowrap">{{ \App\Support\Format::dateTime($delivery->attempted_at) }}</td>
                            <td>{{ $delivery->user?->name ?? 'Deleted user' }}</td>
                            <td class="mono">{{ $delivery->parcel?->tracking_number ?? '—' }}</td>
                            <td>{{ $delivery->channelLabel() }}</td>
                            <td><span class="badge {{ $delivery->status === 'delivered' ? 'badge-success' : ($delivery->status === 'simulated' ? 'badge-info' : 'badge-neutral') }}">{{ $delivery->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No alert attempts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="flash flash-warn mt-3 mb-0">
    <div><strong>Demo data.</strong> The CSV contains made-up parcels only. The test revenue is not real income. No tax, accounting or payout reports are included.</div>
</div>
@endsection
