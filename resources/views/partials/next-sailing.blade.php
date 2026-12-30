@if (! empty($nextSailing))
    <section class="sailing-card sailing-modern" aria-labelledby="sailing-heading" style="background-image: linear-gradient(135deg, rgba(4, 32, 43, 0.95) 0%, rgba(6, 62, 78, 0.8) 55%, rgba(6, 62, 78, 0.55) 100%), url('{{ asset('images/service-sea.jpg') }}');">
        <span class="eyebrow">Next sea sailing</span>
        <h2 id="sailing-heading">{{ $nextSailing->route->name }}</h2>
        <div class="sailing-meta">
            <span><strong>Vessel:</strong> {{ $nextSailing->vessel }}</span>
            <span><strong>Departs:</strong> {{ \App\Support\Format::dateTime($nextSailing->departure_at) }}</span>
            <span><strong>Booking cut-off:</strong> {{ \App\Support\Format::dateTime($nextSailing->booking_cutoff_at) }}</span>
        </div>

        <div data-countdown data-deadline="{{ $nextSailing->departure_at->toIso8601String() }}">
            <div data-countdown-live>
                <div class="countdown-label">Sails in</div>
                <div class="countdown-grid">
                    <div class="countdown-unit"><b data-unit="days">—</b><span>Days</span></div>
                    <div class="countdown-unit"><b data-unit="hours">—</b><span>Hours</span></div>
                    <div class="countdown-unit"><b data-unit="minutes">—</b><span>Min</span></div>
                    <div class="countdown-unit"><b data-unit="seconds">—</b><span>Sec</span></div>
                </div>
            </div>
            <p class="countdown-closed" data-countdown-passed hidden>This sailing has left. Check the schedule or contact support for the next one.</p>
        </div>

        <p class="small">Countdown ends at departure. Book before the cut-off so your parcel can be loaded. Dates and vessel are sample data.</p>
        <a class="btn btn-primary btn-small btn-auto mt-1" href="{{ route('quote.show', ['route_id' => $nextSailing->route_id]) }}">Get a sea freight quote</a>
    </section>
@else
    <div class="sailing-card sailing-modern">
        <span class="eyebrow">Next sea sailing</span>
        <h2>No sailing is scheduled</h2>
        <p class="small">An admin can add a sailing date and booking cut-off in the admin area.</p>
    </div>
@endif
