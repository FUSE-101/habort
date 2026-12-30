@extends('layouts.app')

@section('title', 'Consolidation estimate')

@section('content')
@php $calc = $preview['calculation']; @endphp
<div class="page-head">
    <div>
        <span class="eyebrow">Consolidation estimate</span>
        <h1>Check the saving before you confirm</h1>
        <p class="lead">This is the estimated cost of packing these parcels into one combined parcel on {{ $route->name }}.</p>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('customer.consolidations.index') }}">← Change parcels</a>
</div>

<div class="split">
    <section class="card" aria-labelledby="selected-heading">
        <h2 id="selected-heading">Selected parcels</h2>
        <div class="table-wrap mb-2">
            <table class="data">
                <thead><tr><th scope="col">Parcel</th><th scope="col">Description</th><th scope="col">Weight</th><th scope="col">Volume</th><th scope="col">Quoted</th></tr></thead>
                <tbody>
                    @foreach ($parcels as $parcel)
                        <tr>
                            <td class="mono strong">{{ $parcel->tracking_number }}</td>
                            <td>{{ $parcel->description }}</td>
                            <td class="nowrap">{{ number_format((float) $parcel->actual_weight_kg, 2) }} kg</td>
                            <td class="nowrap">{{ number_format((float) $parcel->volume_cbm, 4) }} CBM</td>
                            <td class="nowrap">{{ \App\Support\Format::money($parcel->quoted_amount, $parcel->currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <dl class="kv">
            <dt>Total real weight</dt><dd>{{ number_format($preview['weight_kg'], 2) }} kg</dd>
            <dt>Total volume</dt><dd>{{ number_format($preview['volume_cbm'], 4) }} CBM</dd>
            <dt>{{ $calc['charge_label'] }}</dt><dd>{{ number_format($calc['chargeable_quantity'], 3) }}</dd>
            <dt>Rate</dt><dd>{{ \App\Support\Format::money($calc['unit_price'], $preview['currency']) }} per {{ $calc['rate']->pricing_basis }}</dd>
            <dt>Minimum charge</dt><dd>{{ \App\Support\Format::money($calc['minimum_charge'], $preview['currency']) }}</dd>
            <dt>Combined cost</dt><dd>{{ \App\Support\Format::money($preview['combined_total'], $preview['currency']) }}</dd>
        </dl>
        @if ($calc['minimum_applied'])
            <div class="flash flash-info mt-1 mb-0"><div>The minimum charge applies to the combined parcel.</div></div>
        @endif
    </section>

    <aside class="card card-accent">
        <h2>Your estimate</h2>
        <p class="muted mb-1">Separate parcels</p>
        <p style="font-size:1.25rem;font-weight:800;text-decoration:line-through;margin-bottom:0.6rem;">{{ \App\Support\Format::money($preview['separate_total'], $preview['currency']) }}</p>
        <p class="muted mb-1">As one combined parcel</p>
        <p style="font-size:1.7rem;font-weight:900;line-height:1.1;margin-bottom:0.7rem;">{{ \App\Support\Format::money($preview['combined_total'], $preview['currency']) }}</p>
        <div class="flash flash-success">
            <div>
                <strong>Estimated saving: {{ \App\Support\Format::money($preview['estimated_saving'], $preview['currency']) }}</strong><br>
                <span class="small">The saving is the separate cost minus the combined cost. It cannot be less than zero.</span>
            </div>
        </div>

        <form method="POST" action="{{ route('customer.consolidations.store') }}" class="mt-2">
            @csrf
            @foreach ($parcelIds as $id)
                <input type="hidden" name="parcel_ids[]" value="{{ $id }}">
            @endforeach
            <button type="submit" class="btn btn-primary btn-large btn-block">Confirm and ask staff to pack</button>
        </form>
        <p class="small muted mt-1 mb-0">Staff will check the parcels. If approved, you get a new combined tracking number and a new balance for the combined cost. The old parcels are then marked as included in it.</p>
      </aside>
</div>
@endsection
