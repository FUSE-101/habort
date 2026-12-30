@if ($events->isEmpty())
    <p class="muted">No updates to show yet.</p>
@else
    <ol class="timeline">
        @foreach ($events as $event)
            <li class="timeline-item {{ $event->event_type === 'delay' ? 'is-delay' : '' }} {{ $loop->last ? 'is-current' : '' }}">
                <p class="timeline-title">
                    @if ($event->status)
                        {{ \App\Models\Parcel::statusLabel($event->status) }}
                    @elseif ($event->event_type === 'delay')
                        Delay update
                    @else
                        Update
                    @endif
                </p>
                <p class="timeline-meta">
                    {{ \App\Support\Format::dateTime($event->occurred_at) }}
                    @if ($event->location) · {{ $event->location }} @endif
                    @if (! empty($showCreator) && $event->creator) · by {{ $event->creator->name }} @endif
                </p>
                @if ($event->note)
                    <p class="timeline-note">{{ $event->note }}</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
