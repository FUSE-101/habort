@extends('layouts.app')

@section('title', 'Staff desk')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Staff area</span>
        <h1>Staff desk</h1>
        <p class="lead">Receive parcels, update statuses, review consolidation requests and answer customers.</p>
    </div>
    <a class="btn btn-primary btn-large btn-auto" href="{{ route('staff.receive.create') }}">Receive a parcel</a>
</div>

<div class="stats mb-3">
    <div class="stat"><div class="stat-label">Pre-alerts expected</div><div class="stat-value">{{ $metrics['prealerts'] }}</div><div class="stat-note">Not matched yet</div></div>
    <div class="stat"><div class="stat-label">Held at warehouse</div><div class="stat-value">{{ $metrics['held'] }}</div><div class="stat-note">Received or packed</div></div>
    <div class="stat"><div class="stat-label">Active parcels</div><div class="stat-value">{{ $metrics['active'] }}</div><div class="stat-note">Not delivered</div></div>
    <div class="stat"><div class="stat-label">Delayed</div><div class="stat-value">{{ $metrics['delayed'] }}</div><div class="stat-note">Active delays</div></div>
    <div class="stat"><div class="stat-label">Combining requests</div><div class="stat-value">{{ $metrics['requests'] }}</div><div class="stat-note">Waiting for review</div></div>
    <div class="stat"><div class="stat-label">Open chats</div><div class="stat-value">{{ $metrics['chats'] }}</div><div class="stat-note">Waiting or assigned</div></div>
</div>

<div class="split">
    <div class="stack">
        <section class="card" aria-labelledby="requests-heading">
            <div class="card-header">
                <h2 id="requests-heading">Consolidation requests waiting</h2>
                <a href="{{ route('staff.consolidations.index') }}">Open queue</a>
            </div>
            @forelse ($requests as $requestItem)
                <div class="parcel-row">
                    <div class="grow">
                        <strong>{{ $requestItem->customer->name }}</strong> · {{ $requestItem->items->count() }} parcels
                        <div class="small muted">{{ $requestItem->route->name }} · separate {{ \App\Support\Format::money($requestItem->separate_total, $requestItem->currency) }} → combined {{ \App\Support\Format::money($requestItem->combined_total, $requestItem->currency) }}</div>
                        <div class="badge-list mt-1">
                            @foreach ($requestItem->items as $item)<span class="badge badge-neutral mono">{{ $item->parcel->tracking_number }}</span>@endforeach
                        </div>
                    </div>
                    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.consolidations.index') }}">Review</a>
                </div>
            @empty
                <p class="muted mb-0">No consolidation requests are waiting.</p>
            @endforelse
        </section>

        <section class="card" aria-labelledby="parcels-heading">
            <div class="card-header">
                <h2 id="parcels-heading">Parcels to move forward</h2>
            </div>
            @forelse ($parcels as $parcel)
                <div class="parcel-row">
                    <div class="grow">
                        <span class="parcel-tracking mono">{{ $parcel->tracking_number }}</span>
                        <div class="parcel-route">{{ $parcel->customer->name }} · {{ $parcel->route->name }}</div>
                        <div class="badge-list mt-1">
                            <span class="badge badge-info">{{ $parcel->statusLabelText() }}</span>
                            @if ($parcel->is_delayed)<span class="badge badge-danger">Delayed</span>@endif
                            @if ($parcel->payment_status === 'unpaid')<span class="badge badge-warn">Unpaid</span>@endif
                        </div>
                    </div>
                    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.parcels.show', $parcel) }}">Open parcel</a>
                </div>
            @empty
                <p class="muted mb-0">No active parcels. Receive one to get started.</p>
            @endforelse
        </section>
    </div>

    <aside class="stack">
        <section class="card" aria-labelledby="chats-heading">
            <div class="card-header">
                <h2 id="chats-heading">Chats needing a person</h2>
                <a href="{{ route('staff.messages.index') }}">All messages</a>
            </div>
            @forelse ($chats as $conversation)
                @php $last = $conversation->messages->last(); @endphp
                <a class="msg-item {{ $conversation->status === 'waiting' ? 'unread' : '' }}" href="{{ route('staff.messages.show', $conversation) }}">
                    <strong>{{ $conversation->displayName() }}</strong>
                    <span class="badge badge-warn">{{ $conversation->statusLabel() }}</span>
                    <div class="msg-preview">{{ $last ? \Illuminate\Support\Str::limit($last->body, 80) : 'No messages yet.' }}</div>
                </a>
            @empty
                <p class="muted mb-0">No open chats. Visitors can use the support chat on the public site.</p>
            @endforelse
        </section>

        <div class="card card-flat">
            <h3>Demo reminder</h3>
            <p class="small muted mb-0">Every status change, delay, reminder and staff reply is recorded in the alert log for the channels the customer chose. SMS, WhatsApp and email are never really sent.</p>
        </div>
    </aside>
</div>
@endsection
