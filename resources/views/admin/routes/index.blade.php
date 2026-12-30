@extends('layouts.app')

@section('title', 'Routes and sailings')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Admin · Routes</span>
        <h1>Routes, sailings and booking cut-offs</h1>
        <p class="lead">Add air and sea routes. Add departure dates for sea sailings and flights. The home page countdown uses the next scheduled or delayed sea sailing.</p>
    </div>
</div>

<div class="split">
    <section aria-labelledby="route-list-heading">
        <h2 id="route-list-heading">Routes</h2>
        @forelse ($routes as $route)
            <article class="card mb-2">
                <div class="admin-item-head">
                    <div>
                        <h3 class="mb-0">{{ $route->name }} <span class="badge {{ $route->freight_mode === 'air' ? 'badge-info' : 'badge-solid' }}">{{ $route->freight_mode === 'air' ? 'Air freight' : 'Sea freight' }}</span></h3>
                        <div class="small muted">{{ $route->origin }} → {{ $route->destination }} · about {{ $route->transit_days }} days</div>
                    </div>
                    <span class="badge {{ $route->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $route->is_active ? 'Active' : 'Inactive' }}</span>
                </div>

                <details class="edit-panel">
                    <summary>Edit route</summary>
                    <div class="edit-body">
                        <form method="POST" action="{{ route('admin.routes.update', $route) }}">
                            @csrf
                            <div class="field">
                                <label for="route-name-{{ $route->id }}">Route name</label>
                                <input id="route-name-{{ $route->id }}" name="name" type="text" value="{{ $route->name }}" maxlength="120" required>
                            </div>
                            <div class="field-row">
                                <div class="field">
                                    <label for="route-mode-{{ $route->id }}">Freight type</label>
                                    <select id="route-mode-{{ $route->id }}" name="freight_mode" required>
                                        <option value="air" @selected($route->freight_mode === 'air')>Air freight</option>
                                        <option value="sea" @selected($route->freight_mode === 'sea')>Sea freight</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="route-days-{{ $route->id }}">Normal transit days</label>
                                    <input id="route-days-{{ $route->id }}" name="transit_days" type="number" min="1" max="120" value="{{ $route->transit_days }}" required>
                                </div>
                            </div>
                            <div class="field-row">
                                <div class="field">
                                    <label for="route-origin-{{ $route->id }}">Origin</label>
                                    <input id="route-origin-{{ $route->id }}" name="origin" type="text" value="{{ $route->origin }}" maxlength="120" required>
                                </div>
                                <div class="field">
                                    <label for="route-dest-{{ $route->id }}">Destination</label>
                                    <input id="route-dest-{{ $route->id }}" name="destination" type="text" value="{{ $route->destination }}" maxlength="120" required>
                                </div>
                            </div>
                            <input type="hidden" name="is_active" value="0">
                            <label class="check mb-2">
                                <input type="checkbox" name="is_active" value="1" @checked($route->is_active)>
                                <span>Route is active and can be quoted</span>
                            </label>
                            <button type="submit" class="btn btn-primary btn-auto">Save route</button>
                        </form>
                    </div>
                </details>

                <hr>

                <h3>Departures</h3>
                @forelse ($route->schedules as $schedule)
                    <div class="admin-item">
                        <div class="admin-item-head">
                            <div>
                                <strong>{{ $schedule->vessel }}</strong>
                                <div class="small muted">Departs {{ \App\Support\Format::dateTime($schedule->departure_at) }} · booking cut-off {{ \App\Support\Format::dateTime($schedule->booking_cutoff_at) }}</div>
                            </div>
                            <span class="badge {{ $schedule->status === 'scheduled' ? 'badge-success' : ($schedule->status === 'delayed' ? 'badge-warn' : 'badge-neutral') }}">{{ $schedule->statusLabel() }}</span>
                        </div>
                        <details class="edit-panel">
                            <summary>Edit departure</summary>
                            <div class="edit-body">
                                <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}">
                                    @csrf
                                    <div class="field">
                                        <label for="vessel-{{ $schedule->id }}">Vessel or flight</label>
                                        <input id="vessel-{{ $schedule->id }}" name="vessel" type="text" value="{{ $schedule->vessel }}" maxlength="100" required>
                                    </div>
                                    <div class="field-row">
                                        <div class="field">
                                            <label for="depart-{{ $schedule->id }}">Departure date and time</label>
                                            <input id="depart-{{ $schedule->id }}" name="departure_at" type="datetime-local" value="{{ $schedule->departure_at->format('Y-m-d\TH:i') }}" required>
                                        </div>
                                        <div class="field">
                                            <label for="cutoff-{{ $schedule->id }}">Booking cut-off</label>
                                            <input id="cutoff-{{ $schedule->id }}" name="booking_cutoff_at" type="datetime-local" value="{{ $schedule->booking_cutoff_at->format('Y-m-d\TH:i') }}" required>
                                        </div>
                                    </div>
                                    <div class="field">
                                        <label for="sched-status-{{ $schedule->id }}">Status</label>
                                        <select id="sched-status-{{ $schedule->id }}" name="status" required>
                                            @foreach (['scheduled' => 'On schedule', 'delayed' => 'Delayed', 'departed' => 'Departed', 'cancelled' => 'Cancelled'] as $value => $label)
                                                <option value="{{ $value }}" @selected($schedule->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-auto">Save departure</button>
                                </form>
                            </div>
                        </details>
                    </div>
                @empty
                    <p class="muted">No departures added for this route yet.</p>
                @endforelse

                <details class="edit-panel">
                    <summary>Add a departure for {{ $route->name }}</summary>
                    <div class="edit-body">
                        <form method="POST" action="{{ route('admin.schedules.store', $route) }}">
                            @csrf
                            <input type="hidden" name="route_id" value="{{ $route->id }}">
                            <div class="field">
                                <label for="new-vessel-{{ $route->id }}">Vessel or flight</label>
                                <input id="new-vessel-{{ $route->id }}" name="vessel" type="text" maxlength="100" value="{{ old('vessel') }}" required placeholder="For example MV Gold Star or Cargo flight KQ-509">
                            </div>
                            <div class="field-row">
                                <div class="field">
                                    <label for="new-depart-{{ $route->id }}">Departure date and time</label>
                                    <input id="new-depart-{{ $route->id }}" name="departure_at" type="datetime-local" value="{{ old('departure_at', now()->addDays(10)->setTime(10, 0)->format('Y-m-d\TH:i')) }}" required>
                                </div>
                                <div class="field">
                                    <label for="new-cutoff-{{ $route->id }}">Booking cut-off</label>
                                    <input id="new-cutoff-{{ $route->id }}" name="booking_cutoff_at" type="datetime-local" value="{{ old('booking_cutoff_at', now()->addDays(5)->setTime(18, 0)->format('Y-m-d\TH:i')) }}" required>
                                </div>
                            </div>
                            <div class="field">
                                <label for="new-schedule-status-{{ $route->id }}">Status</label>
                                <select id="new-schedule-status-{{ $route->id }}" name="status" required>
                                    <option value="scheduled">On schedule</option>
                                    <option value="delayed">Delayed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-auto">Add departure</button>
                        </form>
                    </div>
                </details>
            </article>
        @empty
            <div class="card"><p class="muted mb-0">No routes yet. Add one on the right.</p></div>
        @endforelse
    </section>

    <aside>
        <section class="card card-accent" aria-labelledby="new-route-heading">
            <h2 id="new-route-heading">Add a route</h2>
            <form method="POST" action="{{ route('admin.routes.store') }}">
                @csrf
                <div class="field">
                    <label for="name">Route name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="120" required placeholder="For example US Warehouse to Kumasi (Air)">
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="freight_mode">Freight type</label>
                        <select id="freight_mode" name="freight_mode" required>
                            <option value="air" @selected(old('freight_mode') === 'air')>Air freight</option>
                            <option value="sea" @selected(old('freight_mode') === 'sea')>Sea freight</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="transit_days">Normal transit days</label>
                        <input id="transit_days" name="transit_days" type="number" min="1" max="120" value="{{ old('transit_days', 7) }}" required>
                    </div>
                </div>
                <div class="field">
                    <label for="origin">Origin</label>
                    <input id="origin" name="origin" type="text" value="{{ old('origin', 'New Jersey, USA') }}" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="destination">Destination</label>
                    <input id="destination" name="destination" type="text" value="{{ old('destination') }}" maxlength="120" required placeholder="For example Accra, Ghana">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create route</button>
            </form>
            <p class="small muted mt-1 mb-0">After you create a route, add a rate for it. Air routes need a kg rate. Sea routes need a CBM rate.</p>
        </section>
        <div class="card card-flat mt-2">
            <p class="small muted mb-0"><strong>Demo note:</strong> departure dates are sample dates. The countdown is live in your browser, but no real sailing or flight exists.</p>
        </div>
    </aside>
</div>
@endsection
