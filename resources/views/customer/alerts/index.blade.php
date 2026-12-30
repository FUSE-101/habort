@extends('layouts.app')

@section('title', 'Alerts')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Alerts</span>
        <h1>Alerts and channel choices</h1>
        <p class="lead">Choose how we tell you about each kind of update. In this demo, in-app alerts appear here. SMS, WhatsApp and email are recorded as simulated only.</p>
    </div>
    @if ($notifications->getCollection()->contains(fn ($n) => ! $n->read_at))
        <form method="POST" action="{{ route('customer.alerts.read-all') }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-secondary btn-small btn-auto">Mark all as read</button>
        </form>
    @endif
</div>

<div class="split">
    <section aria-labelledby="inbox-heading">
        <h2 id="inbox-heading">Your in-app alerts</h2>
        @forelse ($notifications as $notification)
            <article class="admin-item {{ ! $notification->read_at ? 'card-accent' : '' }}">
                <div class="admin-item-head">
                    <div>
                        <strong>{{ $notification->title }}</strong>
                        <div class="small muted">{{ $notification->alertTypeLabel() }} · {{ \App\Support\Format::dateTime($notification->created_at) }}</div>
                    </div>
                    <div class="badge-list">
                        <span class="badge {{ $notification->read_at ? 'badge-neutral' : 'badge-info' }}">{{ $notification->read_at ? 'Read' : 'New' }}</span>
                    </div>
                </div>
                <p class="mb-1">{{ $notification->body }}</p>
                @if ($notification->parcel)
                    <p class="small mb-1"><a href="{{ route('customer.parcels.show', $notification->parcel) }}">Open parcel {{ $notification->parcel->tracking_number }}</a></p>
                @endif
                @if ($notification->deliveries->isNotEmpty())
                    <p class="small muted mb-1">Channel log: {{ $notification->deliveries->map(fn ($d) => $d->channelLabel().' — '.$d->statusLabel())->join(' · ') }}</p>
                @endif
                @if (! $notification->read_at)
                    <form method="POST" action="{{ route('customer.alerts.read', $notification) }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-small btn-auto">Mark as read</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="card">
                <p class="muted mb-0">No in-app alerts yet. When a parcel changes status, or staff send a reminder or reply, alerts appear here if you chose in-app for that alert type.</p>
            </div>
        @endforelse
        {{ $notifications->links('partials.pagination') }}
    </section>

    <aside>
        <section class="card" aria-labelledby="prefs-heading">
            <h2 id="prefs-heading">Choose your channels</h2>
            <p class="small muted">Tick the channels you want for each alert type. Untick all channels for an alert type to stop it completely.</p>
            <form method="POST" action="{{ route('customer.alerts.preferences') }}">
                @csrf
                <div class="table-wrap">
                    <table class="pref-table">
                        <thead>
                            <tr>
                                <th scope="col">Alert type</th>
                                @foreach (config('hobort.channels') as $channelLabel)
                                    <th scope="col">{{ $channelLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (config('hobort.alert_types') as $type => $typeLabel)
                                @php $pref = $preferences->get($type); @endphp
                                <tr>
                                    <th scope="row" style="font-size:0.9rem;">{{ $typeLabel }}</th>
                                    @foreach (array_keys(config('hobort.channels')) as $channel)
                                        <td>
                                            <input type="checkbox" name="prefs[{{ $type }}][{{ $channel }}]" value="1"
                                                aria-label="{{ $typeLabel }} by {{ config('hobort.channels.'.$channel) }}"
                                                @checked(old('prefs.'.$type.'.'.$channel, $pref->{$channel}))>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-2 btn-auto">Save alert choices</button>
            </form>
            <div class="flash flash-info mt-2 mb-0">
                <div class="small"><strong>Simulated:</strong> this demo never sends real SMS, WhatsApp or email. Each chosen channel is written to a delivery log so you can see what would be sent. A phone number is needed for SMS and WhatsApp.</div>
            </div>
        </section>
    </aside>
</div>
@endsection
