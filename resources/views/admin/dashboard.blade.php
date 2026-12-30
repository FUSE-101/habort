@extends('layouts.app')

@section('title', 'Admin overview')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Admin area</span>
        <h1>Admin overview</h1>
        <p class="lead">A quick view of the demo. Manage staff, routes, sailing dates, rates and reports from the menu.</p>
    </div>
    <a class="btn btn-primary btn-auto" href="{{ route('admin.reports.index') }}">Open reports</a>
</div>

<div class="stats mb-3">
    <div class="stat"><div class="stat-label">Customers</div><div class="stat-value">{{ $metrics['customers'] }}</div></div>
    <div class="stat"><div class="stat-label">Staff accounts</div><div class="stat-value">{{ $metrics['staff'] }}</div><div class="stat-note"><a href="{{ route('admin.staff.index') }}">Manage staff</a></div></div>
    <div class="stat"><div class="stat-label">Parcels</div><div class="stat-value">{{ $metrics['parcels'] }}</div><div class="stat-note">Combined child parcels not counted</div></div>
    <div class="stat"><div class="stat-label">In transit</div><div class="stat-value">{{ $metrics['in_transit'] }}</div><div class="stat-note">Departed, arrived, customs or out for delivery</div></div>
    <div class="stat"><div class="stat-label">Test revenue</div><div class="stat-value" style="font-size:1.15rem;">{{ \App\Support\Format::money($metrics['test_revenue']) }}</div><div class="stat-note">Simulated payments only</div></div>
    <div class="stat"><div class="stat-label">Outstanding</div><div class="stat-value" style="font-size:1.15rem;">{{ \App\Support\Format::money($metrics['outstanding']) }}</div><div class="stat-note">Unpaid balances</div></div>
    <div class="stat"><div class="stat-label">Open chats</div><div class="stat-value">{{ $metrics['open_chats'] }}</div><div class="stat-note">Waiting or assigned</div></div>
</div>

<div class="split">
    <section class="card" aria-labelledby="recent-parcels-heading">
        <div class="card-header">
            <h2 id="recent-parcels-heading">Newest parcels</h2>
        </div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th scope="col">Tracking</th><th scope="col">Customer</th><th scope="col">Route</th><th scope="col">Status</th><th scope="col">Payment</th></tr></thead>
                <tbody>
                    @forelse ($recentParcels as $parcel)
                        <tr>
                            <td class="mono strong">{{ $parcel->tracking_number }}</td>
                            <td>{{ $parcel->customer->name }}</td>
                            <td>{{ $parcel->route->name }}</td>
                            <td><span class="badge badge-info">{{ $parcel->statusLabelText() }}</span></td>
                            <td><span class="badge {{ $parcel->payment_status === 'paid' ? 'badge-success' : 'badge-warn' }}">{{ $parcel->paymentLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No parcels yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="row mt-2">
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('admin.routes.index') }}">Routes and sailings</a>
            <a class="btn btn-secondary btn-small btn-auto" href="{{ route('admin.rates.index') }}">Rates</a>
        </div>
    </section>

    <aside class="card">
        <h2>Recent staff and admin actions</h2>
        @forelse ($recentLogs as $log)
            <div class="parcel-row">
                <div class="grow">
                    <strong class="small mono">{{ $log->action }}</strong>
                    <div class="small muted">{{ $log->user?->name ?? 'System / guest' }} · {{ \App\Support\Format::dateTime($log->created_at) }} · {{ $log->ip_address }}</div>
                </div>
            </div>
        @empty
            <p class="muted mb-0">No actions logged yet.</p>
        @endforelse
    </aside>
</div>
@endsection
