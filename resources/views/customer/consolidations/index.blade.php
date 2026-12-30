@extends('layouts.app')

@section('title', 'Combine parcels')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Consolidation</span>
        <h1>Combine parcels and see the saving</h1>
        <p class="lead">Choose two or more unpaid parcels that are held at the US warehouse on the same route. We estimate the cost as one combined parcel and show the saving before you confirm.</p>
    </div>
</div>

<section class="card mb-3" aria-labelledby="eligible-heading">
    <h2 id="eligible-heading">Parcels you can combine</h2>
    @if ($eligible->count() < 2)
        <div class="flash flash-info mb-2"><div>You need at least two unpaid parcels, held at the US warehouse, on the same route and not already in a consolidation. You have {{ $eligible->count() }} ready {{ Str::plural('parcel', $eligible->count()) }}.</div></div>
    @endif

    @if ($eligible->isEmpty())
        <p class="muted mb-0">Nothing is ready to combine yet. Paid, delivered and in-transit parcels are not included.</p>
    @else
        <form method="POST" action="{{ route('customer.consolidations.preview') }}">
            @csrf
            <fieldset>
                <legend class="small muted">Select parcels. Choose parcels on the same route only.</legend>
                <div class="stack-sm">
                    @foreach ($eligible as $parcel)
                        <label class="check">
                            <input type="checkbox" name="parcel_ids[]" value="{{ $parcel->id }}" @checked(in_array($parcel->id, array_map('intval', (array) old('parcel_ids', []))))>
                            <span>
                                <strong class="mono">{{ $parcel->tracking_number }}</strong>
                                <span class="small muted"> · {{ $parcel->route->name }} · {{ $parcel->statusLabelText() }}</span><br>
                                <span class="small">{{ $parcel->description }} · {{ number_format((float) $parcel->actual_weight_kg, 2) }} kg · {{ number_format((float) $parcel->volume_cbm, 4) }} CBM · quoted {{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <button type="submit" class="btn btn-primary btn-large btn-auto">See estimated saving</button>
            <p class="small muted mt-1 mb-0">Next step shows the estimate. Nothing is packed until staff approve your request.</p>
        </form>
    @endif
</section>

<section aria-labelledby="my-combines-heading">
    <h2 id="my-combines-heading">Your consolidation requests</h2>
    @forelse ($consolidations as $consolidation)
        <article class="admin-item">
            <div class="admin-item-head">
                <div>
                    <strong>Request #{{ $consolidation->id }}</strong> · {{ $consolidation->route->name }}
                    <div class="small muted">Asked {{ \App\Support\Format::dateTime($consolidation->created_at) }}@if ($consolidation->reviewed_at) · Reviewed {{ \App\Support\Format::dateTime($consolidation->reviewed_at) }}@endif</div>
                </div>
                <span class="badge {{ $consolidation->status === 'packed' ? 'badge-success' : ($consolidation->status === 'cancelled' ? 'badge-neutral' : 'badge-warn') }}">{{ $consolidation->statusLabel() }}</span>
            </div>
            <dl class="kv">
                <dt>Separate cost</dt><dd>{{ \App\Support\Format::money($consolidation->separate_total, $consolidation->currency) }}</dd>
                <dt>Combined cost</dt><dd>{{ \App\Support\Format::money($consolidation->combined_total, $consolidation->currency) }}</dd>
                <dt>Estimated saving</dt><dd class="strong">{{ \App\Support\Format::money($consolidation->estimated_saving, $consolidation->currency) }}</dd>
                <dt>Parcels</dt><dd class="badge-list">@foreach ($consolidation->items as $item)<a class="badge badge-neutral mono" href="{{ route('customer.parcels.show', $item->parcel) }}">{{ $item->parcel->tracking_number }}</a>@endforeach</dd>
                @if ($consolidation->masterParcel)
                    <dt>Combined parcel</dt><dd><a class="strong mono" href="{{ route('customer.parcels.show', $consolidation->masterParcel) }}">{{ $consolidation->masterParcel->tracking_number }}</a></dd>
                @endif
                @if ($consolidation->staff_note)<dt>Staff note</dt><dd>{{ $consolidation->staff_note }}</dd>@endif
            </dl>
        </article>
    @empty
        <div class="card"><p class="muted mb-0">No requests yet. Select parcels above to see an estimate.</p></div>
    @endforelse
    {{ $consolidations->links('partials.pagination') }}
</section>
@endsection
