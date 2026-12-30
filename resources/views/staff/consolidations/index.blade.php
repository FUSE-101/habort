@extends('layouts.app')

@section('title', 'Consolidation queue')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Staff area</span>
        <h1>Consolidation queue</h1>
        <p class="lead">Check each request, then approve to pack the parcels into one combined parcel. The customer gets a new tracking number and can pay the combined balance.</p>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.dashboard') }}">← Staff desk</a>
</div>

<section class="section" aria-labelledby="waiting-heading">
    <h2 id="waiting-heading">Waiting for review</h2>
    @forelse ($requests as $requestItem)
        <article class="card mb-2">
            <div class="card-header">
                <div>
                    <h3 class="mb-0">Request #{{ $requestItem->id }} · {{ $requestItem->customer->name }}</h3>
                    <div class="small muted">{{ $requestItem->route->name }} · asked {{ \App\Support\Format::dateTime($requestItem->created_at) }}</div>
                </div>
                <span class="badge badge-warn">Waiting for review</span>
            </div>

            <div class="table-wrap mb-2">
                <table class="data">
                    <thead><tr><th scope="col">Parcel</th><th scope="col">Description</th><th scope="col">Weight</th><th scope="col">Volume</th><th scope="col">Quoted</th></tr></thead>
                    <tbody>
                        @foreach ($requestItem->items as $item)
                            @php $parcel = $item->parcel; @endphp
                            <tr>
                                <td><a class="mono strong" href="{{ route('staff.parcels.show', $parcel) }}">{{ $parcel->tracking_number }}</a></td>
                                <td>{{ $parcel->description }} <span class="badge badge-neutral">{{ $parcel->statusLabelText() }}</span></td>
                                <td class="nowrap">{{ number_format((float) $parcel->actual_weight_kg, 2) }} kg</td>
                                <td class="nowrap">{{ number_format((float) $parcel->volume_cbm, 4) }} CBM</td>
                                <td class="nowrap">{{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="stats mb-2">
                <div class="stat"><div class="stat-label">Separate cost</div><div class="stat-value" style="font-size:1.1rem;">{{ \App\Support\Format::money($requestItem->separate_total, $requestItem->currency) }}</div></div>
                <div class="stat"><div class="stat-label">Combined cost</div><div class="stat-value" style="font-size:1.1rem;">{{ \App\Support\Format::money($requestItem->combined_total, $requestItem->currency) }}</div></div>
                <div class="stat"><div class="stat-label">Estimated saving</div><div class="stat-value" style="font-size:1.1rem;">{{ \App\Support\Format::money($requestItem->estimated_saving, $requestItem->currency) }}</div></div>
            </div>

            <form method="POST" action="{{ route('staff.consolidations.approve', $requestItem) }}" class="mb-2">
                @csrf
                <div class="field">
                    <label for="approve-note-{{ $requestItem->id }}">Note for the customer <span class="optional">(optional)</span></label>
                    <input id="approve-note-{{ $requestItem->id }}" name="staff_note" type="text" maxlength="500" placeholder="For example: packed in one large box">
                </div>
                <button type="submit" class="btn btn-primary btn-auto">Approve and pack into one parcel</button>
            </form>

            <details class="edit-panel">
                <summary>Cancel this request instead</summary>
                <div class="edit-body">
                    <form method="POST" action="{{ route('staff.consolidations.cancel', $requestItem) }}">
                        @csrf
                        <div class="field">
                            <label for="cancel-note-{{ $requestItem->id }}">Reason for the customer <span class="optional">(optional)</span></label>
                            <input id="cancel-note-{{ $requestItem->id }}" name="staff_note" type="text" maxlength="500">
                        </div>
                        <button type="submit" class="btn btn-secondary btn-auto">Cancel request and free the parcels</button>
                    </form>
                </div>
            </details>
        </article>
    @empty
        <div class="card"><p class="muted mb-0">No requests are waiting. A customer can create one from “Combine parcels” in the customer area.</p></div>
    @endforelse
</section>

<section aria-labelledby="recent-heading">
    <h2 id="recent-heading">Recently reviewed</h2>
    @forelse ($recent as $requestItem)
        <article class="admin-item">
            <div class="admin-item-head">
                <div>
                    <strong>Request #{{ $requestItem->id }} · {{ $requestItem->customer->name }}</strong>
                    <div class="small muted">{{ $requestItem->route->name }} · reviewed {{ \App\Support\Format::dateTime($requestItem->reviewed_at) }}@if ($requestItem->reviewer) by {{ $requestItem->reviewer->name }}@endif</div>
                </div>
                <span class="badge {{ $requestItem->status === 'packed' ? 'badge-success' : 'badge-neutral' }}">{{ $requestItem->statusLabel() }}</span>
            </div>
            <p class="small mb-1">Separate {{ \App\Support\Format::money($requestItem->separate_total, $requestItem->currency) }} → combined {{ \App\Support\Format::money($requestItem->combined_total, $requestItem->currency) }} · saving {{ \App\Support\Format::money($requestItem->estimated_saving, $requestItem->currency) }}</p>
            @if ($requestItem->masterParcel)
                <p class="small mb-1">Combined parcel: <a class="mono strong" href="{{ route('staff.parcels.show', $requestItem->masterParcel) }}">{{ $requestItem->masterParcel->tracking_number }}</a></p>
            @endif
            @if ($requestItem->staff_note)<p class="small muted mb-0">Note: {{ $requestItem->staff_note }}</p>@endif
        </article>
    @empty
        <div class="card"><p class="muted mb-0">No reviewed requests yet.</p></div>
    @endforelse
</section>
@endsection
